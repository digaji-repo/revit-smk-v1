--
-- PostgreSQL database dump
--

\restrict KwLmbv5kIKzzeBbhgCx5RibfgnbqMDFG0Pqwuv2E5yOGeSe0cHzngNT6H9fXH9T

-- Dumped from database version 16.16 (Ubuntu 16.16-0ubuntu0.24.04.1)
-- Dumped by pg_dump version 16.16 (Ubuntu 16.16-0ubuntu0.24.04.1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: fn_child_guard(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_child_guard() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  tid BIGINT;
  st  TEXT;
BEGIN
  tid := COALESCE(NEW.transaction_id, OLD.transaction_id);
  SELECT status INTO st FROM transactions WHERE id = tid;
  IF st = 'posted' THEN
    IF TG_TABLE_NAME = 'transaction_taxes' AND TG_OP = 'UPDATE'
       AND (NEW.transaction_id, NEW.tax_type_id, NEW.rule_id, NEW.base_amount, NEW.rate, NEW.tax_amount)
           IS NOT DISTINCT FROM
           (OLD.transaction_id, OLD.tax_type_id, OLD.rule_id, OLD.base_amount, OLD.rate, OLD.tax_amount) THEN
      RETURN NEW; -- boleh: mengisi deposit_id saat pajak disetor
    END IF;
    RAISE EXCEPTION 'Rincian/pajak dari transaksi posted (id=%) tidak boleh diubah.', tid;
  END IF;
  IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
  RETURN NEW;
END
$$;


--
-- Name: fn_items_guard(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_items_guard() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  tid BIGINT;
  st  TEXT;
BEGIN
  tid := COALESCE(NEW.transaction_id, OLD.transaction_id);
  SELECT status INTO st FROM transactions WHERE id = tid;
  IF st = 'posted' THEN
    RAISE EXCEPTION 'Rincian dari transaksi posted (id=%) tidak boleh diubah.', tid;
  END IF;
  IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
  RETURN NEW;
END
$$;


--
-- Name: fn_taxes_guard(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_taxes_guard() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  tid BIGINT;
  st  TEXT;
BEGIN
  tid := COALESCE(NEW.transaction_id, OLD.transaction_id);
  SELECT status INTO st FROM transactions WHERE id = tid;
  IF st = 'posted' THEN
    IF TG_OP = 'UPDATE'
       AND (NEW.transaction_id, NEW.tax_type_id, NEW.rule_id, NEW.base_amount, NEW.rate, NEW.tax_amount)
           IS NOT DISTINCT FROM
           (OLD.transaction_id, OLD.tax_type_id, OLD.rule_id, OLD.base_amount, OLD.rate, OLD.tax_amount) THEN
      RETURN NEW; -- boleh: mengisi deposit_id saat pajak disetor
    END IF;
    RAISE EXCEPTION 'Pajak dari transaksi posted (id=%) tidak boleh diubah.', tid;
  END IF;
  IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
  RETURN NEW;
END
$$;


--
-- Name: fn_txn_guard(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_txn_guard() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  p RECORD;
BEGIN
  IF TG_OP = 'DELETE' THEN
    IF OLD.status = 'posted' THEN
      RAISE EXCEPTION 'Transaksi posted (id=%) tidak boleh dihapus. Buat transaksi pembalik.', OLD.id;
    END IF;
    RETURN OLD;
  END IF;

  IF TG_OP = 'UPDATE' AND OLD.status = 'posted' THEN
    IF (NEW.program_id, NEW.account_id, NEW.period_id, NEW.txn_date, NEW.direction, NEW.txn_type,
        NEW.category_id, NEW.doc_no, NEW.amount, NEW.payee_id, NEW.status, NEW.description)
       IS DISTINCT FROM
       (OLD.program_id, OLD.account_id, OLD.period_id, OLD.txn_date, OLD.direction, OLD.txn_type,
        OLD.category_id, OLD.doc_no, OLD.amount, OLD.payee_id, OLD.status, OLD.description) THEN
      RAISE EXCEPTION 'Transaksi posted (id=%) tidak boleh diubah. Buat transaksi pembalik.', OLD.id;
    END IF;
    RETURN NEW;
  END IF;

  SELECT status, year, month INTO p FROM periods WHERE id = NEW.period_id;
  IF p.status = 'closed' THEN
    RAISE EXCEPTION 'Periode %-% sudah ditutup. Transaksi tidak bisa ditulis.', p.year, p.month;
  END IF;
  IF date_trunc('month', NEW.txn_date) <> make_date(p.year::int, p.month::int, 1)::timestamp THEN
    RAISE EXCEPTION 'Tanggal % tidak sesuai dengan periode %-%.', NEW.txn_date, p.year, p.month;
  END IF;
  RETURN NEW;
END
$$;


--
-- Name: fn_txn_post_check(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_txn_post_check() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
DECLARE
  item_sum NUMERIC;
  item_cnt INT;
  ob       NUMERIC;
  minbal   NUMERIC;
BEGIN
  IF NEW.status <> 'posted' THEN RETURN NULL; END IF;

  SELECT COALESCE(SUM(line_total), 0), COUNT(*) INTO item_sum, item_cnt
    FROM transaction_items WHERE transaction_id = NEW.id;
  IF item_cnt > 0 AND item_sum <> NEW.amount THEN
    RAISE EXCEPTION 'Total rincian (%) tidak sama dengan nilai transaksi (%), id=%', item_sum, NEW.amount, NEW.id;
  END IF;

  SELECT opening_balance INTO ob FROM accounts WHERE id = NEW.account_id;
  SELECT MIN(rb) INTO minbal FROM (
    SELECT ob + SUM(CASE WHEN direction = 'IN' THEN amount ELSE -amount END)
             OVER (ORDER BY txn_date, seq_no, id) AS rb
    FROM transactions WHERE account_id = NEW.account_id AND status = 'posted'
  ) s;
  IF minbal < 0 THEN
    RAISE EXCEPTION 'Saldo rekening (id=%) menjadi minus (%) setelah transaksi id=%', NEW.account_id, minbal, NEW.id;
  END IF;
  RETURN NULL;
END
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: accounts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.accounts (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    type character varying(6) NOT NULL,
    name character varying(100) NOT NULL,
    bank_name character varying(100),
    account_no character varying(40),
    opening_balance numeric(18,2) DEFAULT 0 NOT NULL,
    opening_date date,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_accounts_2 CHECK (((type)::text = ANY ((ARRAY['BANK'::character varying, 'CASH'::character varying])::text[])))
);


--
-- Name: accounts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.accounts_id_seq OWNED BY public.accounts.id;


--
-- Name: assets; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.assets (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    acquired_date date NOT NULL,
    bast_no character varying(60),
    name character varying(255) NOT NULL,
    brand character varying(100),
    spec text,
    qty numeric(14,3) DEFAULT 1 NOT NULL,
    unit character varying(20),
    unit_price numeric(18,2) DEFAULT 0 NOT NULL,
    acquisition_value numeric(18,2) DEFAULT 0 NOT NULL,
    condition character varying(20) DEFAULT 'Baik'::character varying NOT NULL,
    transaction_item_id bigint,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: assets_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.assets_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: assets_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.assets_id_seq OWNED BY public.assets.id;


--
-- Name: attachments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.attachments (
    id bigint NOT NULL,
    entity_type character varying(30) NOT NULL,
    entity_id bigint NOT NULL,
    file_path character varying(255) NOT NULL,
    original_name character varying(255),
    mime character varying(100),
    size_bytes bigint,
    sha256 character varying(64),
    uploaded_by bigint,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: attachments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.attachments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: attachments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.attachments_id_seq OWNED BY public.attachments.id;


--
-- Name: attendances; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.attendances (
    id bigint NOT NULL,
    work_week_id bigint NOT NULL,
    worker_id bigint NOT NULL,
    work_date date NOT NULL,
    hok numeric(3,1) DEFAULT 1 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: attendances_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.attendances_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: attendances_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.attendances_id_seq OWNED BY public.attendances.id;


--
-- Name: audit_logs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.audit_logs (
    id bigint NOT NULL,
    user_id bigint,
    entity character varying(40) NOT NULL,
    entity_id bigint,
    action character varying(20) NOT NULL,
    before jsonb,
    after jsonb,
    ip character varying(45),
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: audit_logs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.audit_logs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: audit_logs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.audit_logs_id_seq OWNED BY public.audit_logs.id;


--
-- Name: committee_members; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.committee_members (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    name character varying(150) NOT NULL,
    nip character varying(30),
    "position" character varying(100) NOT NULL,
    rank_gol character varying(60),
    tax_group character varying(20),
    npwp character varying(30),
    bank_account character varying(60),
    monthly_honor numeric(18,2) DEFAULT 0 NOT NULL,
    sort_order smallint DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: committee_members_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.committee_members_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: committee_members_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.committee_members_id_seq OWNED BY public.committee_members.id;


--
-- Name: cost_categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cost_categories (
    id bigint NOT NULL,
    code character varying(10) NOT NULL,
    name character varying(100) NOT NULL,
    description text,
    sort_order smallint DEFAULT 0 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: cost_categories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cost_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cost_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cost_categories_id_seq OWNED BY public.cost_categories.id;


--
-- Name: document_sequences; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.document_sequences (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    doc_type character varying(10) NOT NULL,
    year smallint NOT NULL,
    last_no integer DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: document_sequences_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.document_sequences_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: document_sequences_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.document_sequences_id_seq OWNED BY public.document_sequences.id;


--
-- Name: fund_tranches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fund_tranches (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    tranche_no smallint NOT NULL,
    percentage numeric(5,2) NOT NULL,
    planned_amount numeric(18,2) DEFAULT 0 NOT NULL,
    received_amount numeric(18,2) DEFAULT 0 NOT NULL,
    received_date date,
    status character varying(12) DEFAULT 'planned'::character varying NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_fund_tranches_6 CHECK (((percentage > (0)::numeric) AND (percentage <= (100)::numeric))),
    CONSTRAINT chk_fund_tranches_7 CHECK (((status)::text = ANY ((ARRAY['planned'::character varying, 'received'::character varying])::text[])))
);


--
-- Name: fund_tranches_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.fund_tranches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: fund_tranches_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.fund_tranches_id_seq OWNED BY public.fund_tranches.id;


--
-- Name: honorariums; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.honorariums (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    period_id bigint NOT NULL,
    member_id bigint NOT NULL,
    gross numeric(18,2) DEFAULT 0 NOT NULL,
    tax_amount numeric(18,2) DEFAULT 0 NOT NULL,
    net numeric(18,2) DEFAULT 0 NOT NULL,
    transaction_id bigint,
    status character varying(10) DEFAULT 'draft'::character varying NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: honorariums_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.honorariums_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: honorariums_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.honorariums_id_seq OWNED BY public.honorariums.id;


--
-- Name: management_budget_lines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.management_budget_lines (
    id bigint NOT NULL,
    section_id bigint NOT NULL,
    code character varying(15),
    description character varying(255) NOT NULL,
    weight numeric(7,4) DEFAULT 0 NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: management_budget_lines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.management_budget_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: management_budget_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.management_budget_lines_id_seq OWNED BY public.management_budget_lines.id;


--
-- Name: management_budget_sections; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.management_budget_sections (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    section character varying(15) NOT NULL,
    total_amount numeric(18,2) DEFAULT 0 NOT NULL,
    note text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: management_budget_sections_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.management_budget_sections_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: management_budget_sections_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.management_budget_sections_id_seq OWNED BY public.management_budget_sections.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id bigint NOT NULL,
    version character varying(255) NOT NULL,
    class character varying(255) NOT NULL,
    "group" character varying(255) NOT NULL,
    namespace character varying(255) NOT NULL,
    "time" integer NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: payee_tax_profiles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payee_tax_profiles (
    id bigint NOT NULL,
    payee_id bigint NOT NULL,
    has_npwp smallint DEFAULT 0 NOT NULL,
    npwp character varying(30),
    tax_group character varying(20),
    business_type character varying(60),
    exempt_reason text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: payee_tax_profiles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payee_tax_profiles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payee_tax_profiles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payee_tax_profiles_id_seq OWNED BY public.payee_tax_profiles.id;


--
-- Name: payees; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payees (
    id bigint NOT NULL,
    school_id bigint NOT NULL,
    name character varying(150) NOT NULL,
    kind character varying(20) DEFAULT 'toko'::character varying NOT NULL,
    nik character varying(20),
    address text,
    bank_account character varying(60),
    note text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_payees_5 CHECK (((kind)::text = ANY ((ARRAY['toko'::character varying, 'jasa'::character varying, 'tenaga_ahli'::character varying, 'pekerja'::character varying, 'panitia'::character varying, 'pegawai'::character varying, 'lainnya'::character varying])::text[])))
);


--
-- Name: payees_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payees_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payees_id_seq OWNED BY public.payees.id;


--
-- Name: payroll_lines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payroll_lines (
    id bigint NOT NULL,
    work_week_id bigint NOT NULL,
    worker_id bigint NOT NULL,
    total_hok numeric(6,1) DEFAULT 0 NOT NULL,
    gross numeric(18,2) DEFAULT 0 NOT NULL,
    tax_amount numeric(18,2) DEFAULT 0 NOT NULL,
    transaction_id bigint,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: payroll_lines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payroll_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payroll_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payroll_lines_id_seq OWNED BY public.payroll_lines.id;


--
-- Name: periods; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.periods (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    year smallint NOT NULL,
    month smallint NOT NULL,
    status character varying(10) DEFAULT 'open'::character varying NOT NULL,
    closed_by bigint,
    closed_at timestamp without time zone,
    reopen_reason text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_periods_3 CHECK (((month >= 1) AND (month <= 12))),
    CONSTRAINT chk_periods_4 CHECK (((status)::text = ANY ((ARRAY['open'::character varying, 'closed'::character varying])::text[])))
);


--
-- Name: periods_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.periods_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: periods_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.periods_id_seq OWNED BY public.periods.id;


--
-- Name: program_officials; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.program_officials (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    role character varying(20) NOT NULL,
    name character varying(150) NOT NULL,
    nip character varying(30),
    npwp character varying(30),
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: program_officials_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.program_officials_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: program_officials_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.program_officials_id_seq OWNED BY public.program_officials.id;


--
-- Name: programs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.programs (
    id bigint NOT NULL,
    school_id bigint NOT NULL,
    name character varying(200) NOT NULL,
    committee_name character varying(200),
    fiscal_year smallint NOT NULL,
    total_budget numeric(18,2) DEFAULT 0 NOT NULL,
    status character varying(15) DEFAULT 'active'::character varying NOT NULL,
    start_date date,
    end_date date,
    funding_source character varying(150),
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: programs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.programs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: programs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.programs_id_seq OWNED BY public.programs.id;


--
-- Name: rpd; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rpd (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    rpd_no smallint NOT NULL,
    tranche_id bigint,
    title character varying(200),
    status character varying(12) DEFAULT 'draft'::character varying NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: rpd_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.rpd_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rpd_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.rpd_id_seq OWNED BY public.rpd.id;


--
-- Name: rpd_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rpd_items (
    id bigint NOT NULL,
    rpd_id bigint NOT NULL,
    parent_id bigint,
    code character varying(15),
    description text NOT NULL,
    volume numeric(14,3),
    unit character varying(20),
    unit_price numeric(18,2),
    amount numeric(18,2) DEFAULT 0 NOT NULL,
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: rpd_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.rpd_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rpd_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.rpd_items_id_seq OWNED BY public.rpd_items.id;


--
-- Name: school_users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.school_users (
    id bigint NOT NULL,
    school_id bigint NOT NULL,
    user_id bigint NOT NULL,
    role character varying(20) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_school_users_1 CHECK (((role)::text = ANY ((ARRAY['admin'::character varying, 'bendahara'::character varying, 'ketua_p2sp'::character varying, 'kepsek'::character varying, 'perencana'::character varying, 'pengawas'::character varying, 'auditor'::character varying])::text[])))
);


--
-- Name: school_users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.school_users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: school_users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.school_users_id_seq OWNED BY public.school_users.id;


--
-- Name: schools; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.schools (
    id bigint NOT NULL,
    npsn character varying(20) NOT NULL,
    name character varying(150) NOT NULL,
    address text,
    kecamatan character varying(100),
    kabupaten character varying(100) NOT NULL,
    provinsi character varying(100) NOT NULL,
    signature_city character varying(100),
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: schools_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.schools_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: schools_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.schools_id_seq OWNED BY public.schools.id;


--
-- Name: tax_deposits; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tax_deposits (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    tax_type_id bigint NOT NULL,
    masa_pajak character varying(7) NOT NULL,
    amount numeric(18,2) DEFAULT 0 NOT NULL,
    ntpn character varying(30),
    billing_code character varying(30),
    deposit_date date,
    status character varying(10) DEFAULT 'draft'::character varying NOT NULL,
    created_by bigint,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_tax_deposits_19 CHECK (((status)::text = ANY ((ARRAY['draft'::character varying, 'deposited'::character varying])::text[])))
);


--
-- Name: tax_deposits_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tax_deposits_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tax_deposits_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tax_deposits_id_seq OWNED BY public.tax_deposits.id;


--
-- Name: tax_rule_tiers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tax_rule_tiers (
    id bigint NOT NULL,
    rule_id bigint NOT NULL,
    from_amount numeric(18,2) DEFAULT 0 NOT NULL,
    to_amount numeric(18,2),
    rate numeric(8,4) NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: tax_rule_tiers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tax_rule_tiers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tax_rule_tiers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tax_rule_tiers_id_seq OWNED BY public.tax_rule_tiers.id;


--
-- Name: tax_rules; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tax_rules (
    id bigint NOT NULL,
    tax_type_id bigint NOT NULL,
    code character varying(40) NOT NULL,
    name character varying(150) NOT NULL,
    conditions jsonb NOT NULL,
    method character varying(30) NOT NULL,
    rate numeric(8,4) DEFAULT 0 NOT NULL,
    factor numeric(9,6) DEFAULT 1 NOT NULL,
    price_includes_tax smallint DEFAULT 0 NOT NULL,
    rounding smallint DEFAULT 2 NOT NULL,
    min_amount numeric(18,2) DEFAULT 0 NOT NULL,
    valid_from date NOT NULL,
    valid_to date,
    priority integer DEFAULT 100 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    needs_confirmation smallint DEFAULT 1 NOT NULL,
    source_note text,
    confirmed_by character varying(150),
    confirmed_at timestamp without time zone,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_tax_rules_10 CHECK (((valid_to IS NULL) OR (valid_to >= valid_from))),
    CONSTRAINT chk_tax_rules_11 CHECK (((rate >= (0)::numeric) AND (factor > (0)::numeric) AND (min_amount >= (0)::numeric))),
    CONSTRAINT chk_tax_rules_9 CHECK (((method)::text = ANY ((ARRAY['extract_from_inclusive'::character varying, 'percent_of_gross'::character varying, 'percent_of_dpp'::character varying, 'dpp_nilai_lain'::character varying, 'tiered'::character varying, 'fixed'::character varying])::text[])))
);


--
-- Name: tax_rules_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tax_rules_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tax_rules_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tax_rules_id_seq OWNED BY public.tax_rules.id;


--
-- Name: tax_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tax_types (
    id bigint NOT NULL,
    code character varying(20) NOT NULL,
    name character varying(100) NOT NULL,
    kind character varying(10) DEFAULT 'withheld'::character varying NOT NULL,
    deposit_group character varying(20),
    sort_order smallint DEFAULT 0 NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_tax_types_8 CHECK (((kind)::text = ANY ((ARRAY['withheld'::character varying, 'added'::character varying])::text[])))
);


--
-- Name: tax_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tax_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tax_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tax_types_id_seq OWNED BY public.tax_types.id;


--
-- Name: transaction_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transaction_items (
    id bigint NOT NULL,
    transaction_id bigint NOT NULL,
    line_no smallint DEFAULT 1 NOT NULL,
    category_id bigint,
    item_name character varying(255) NOT NULL,
    qty numeric(14,3) DEFAULT 1 NOT NULL,
    unit character varying(20),
    unit_price numeric(18,2) NOT NULL,
    line_total numeric(18,2) NOT NULL,
    is_asset smallint DEFAULT 0 NOT NULL,
    rpd_item_id bigint,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_transaction_items_16 CHECK ((qty > (0)::numeric)),
    CONSTRAINT chk_transaction_items_17 CHECK ((unit_price >= (0)::numeric)),
    CONSTRAINT chk_transaction_items_18 CHECK ((line_total >= (0)::numeric))
);


--
-- Name: transaction_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.transaction_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: transaction_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.transaction_items_id_seq OWNED BY public.transaction_items.id;


--
-- Name: transaction_taxes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transaction_taxes (
    id bigint NOT NULL,
    transaction_id bigint NOT NULL,
    tax_type_id bigint NOT NULL,
    rule_id bigint,
    rule_snapshot jsonb,
    base_amount numeric(18,2) DEFAULT 0 NOT NULL,
    rate numeric(8,4) DEFAULT 0 NOT NULL,
    tax_amount numeric(18,2) DEFAULT 0 NOT NULL,
    is_overridden smallint DEFAULT 0 NOT NULL,
    override_reason text,
    overridden_by bigint,
    deposit_id bigint,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: transaction_taxes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.transaction_taxes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: transaction_taxes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.transaction_taxes_id_seq OWNED BY public.transaction_taxes.id;


--
-- Name: transactions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transactions (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    account_id bigint NOT NULL,
    period_id bigint NOT NULL,
    txn_date date NOT NULL,
    direction character varying(3) NOT NULL,
    txn_type character varying(20) NOT NULL,
    category_id bigint,
    doc_no character varying(30),
    seq_no integer DEFAULT 0 NOT NULL,
    description text NOT NULL,
    amount numeric(18,2) NOT NULL,
    payee_id bigint,
    transfer_group_id character varying(36),
    reversal_of_id bigint,
    status character varying(10) DEFAULT 'draft'::character varying NOT NULL,
    created_by bigint,
    approved_by bigint,
    posted_at timestamp without time zone,
    notes text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_transactions_12 CHECK (((direction)::text = ANY ((ARRAY['IN'::character varying, 'OUT'::character varying])::text[]))),
    CONSTRAINT chk_transactions_13 CHECK ((amount > (0)::numeric)),
    CONSTRAINT chk_transactions_14 CHECK (((status)::text = ANY ((ARRAY['draft'::character varying, 'posted'::character varying])::text[]))),
    CONSTRAINT chk_transactions_15 CHECK (((txn_type)::text = ANY ((ARRAY['tranche_receipt'::character varying, 'cash_withdrawal'::character varying, 'expense'::character varying, 'payroll'::character varying, 'honorarium'::character varying, 'tax_payment'::character varying, 'adjustment'::character varying, 'reversal'::character varying])::text[])))
);


--
-- Name: transactions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.transactions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: transactions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.transactions_id_seq OWNED BY public.transactions.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(150) NOT NULL,
    email character varying(150) NOT NULL,
    password_hash character varying(255) NOT NULL,
    is_active smallint DEFAULT 1 NOT NULL,
    last_login_at timestamp without time zone,
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: v_ledger; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_ledger AS
 SELECT t.id,
    t.program_id,
    t.account_id,
    a.type AS account_type,
    t.period_id,
    t.txn_date,
    t.seq_no,
    t.doc_no,
    t.txn_type,
    t.description,
    t.direction,
        CASE
            WHEN ((t.direction)::text = 'IN'::text) THEN t.amount
            ELSE NULL::numeric
        END AS masuk,
        CASE
            WHEN ((t.direction)::text = 'OUT'::text) THEN t.amount
            ELSE NULL::numeric
        END AS keluar,
    (a.opening_balance + sum(
        CASE
            WHEN ((t.direction)::text = 'IN'::text) THEN t.amount
            ELSE (- t.amount)
        END) OVER (PARTITION BY t.account_id ORDER BY t.txn_date, t.seq_no, t.id)) AS saldo
   FROM (public.transactions t
     JOIN public.accounts a ON ((a.id = t.account_id)))
  WHERE ((t.status)::text = 'posted'::text);


--
-- Name: v_management_budget; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_management_budget AS
 SELECT s.program_id,
    s.section,
    l.code,
    l.description,
    l.weight,
    s.total_amount,
    round((l.weight * s.total_amount), 2) AS ceiling_amount
   FROM (public.management_budget_lines l
     JOIN public.management_budget_sections s ON ((s.id = l.section_id)));


--
-- Name: v_monthly_cost; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_monthly_cost AS
 SELECT t.program_id,
    p.year,
    p.month,
    c.code AS category_code,
    c.name AS category_name,
    sum(i.line_total) AS total
   FROM (((public.transaction_items i
     JOIN public.transactions t ON ((t.id = i.transaction_id)))
     JOIN public.periods p ON ((p.id = t.period_id)))
     JOIN public.cost_categories c ON ((c.id = i.category_id)))
  WHERE (((t.status)::text = 'posted'::text) AND ((t.direction)::text = 'OUT'::text) AND ((t.txn_type)::text = ANY ((ARRAY['expense'::character varying, 'payroll'::character varying, 'honorarium'::character varying])::text[])))
  GROUP BY t.program_id, p.year, p.month, c.code, c.name;


--
-- Name: v_tax_summary; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_tax_summary AS
 SELECT t.program_id,
    p.year,
    p.month,
    tt.code AS tax_code,
    tt.name AS tax_name,
    sum(x.base_amount) AS total_base,
    sum(x.tax_amount) AS total_tax,
    sum(
        CASE
            WHEN (x.deposit_id IS NULL) THEN x.tax_amount
            ELSE (0)::numeric
        END) AS not_deposited
   FROM (((public.transaction_taxes x
     JOIN public.transactions t ON ((t.id = x.transaction_id)))
     JOIN public.periods p ON ((p.id = t.period_id)))
     JOIN public.tax_types tt ON ((tt.id = x.tax_type_id)))
  WHERE ((t.status)::text = 'posted'::text)
  GROUP BY t.program_id, p.year, p.month, tt.code, tt.name;


--
-- Name: work_weeks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.work_weeks (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    week_no smallint NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    work_package character varying(200),
    created_at timestamp without time zone,
    updated_at timestamp without time zone
);


--
-- Name: work_weeks_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.work_weeks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: work_weeks_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.work_weeks_id_seq OWNED BY public.work_weeks.id;


--
-- Name: workers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.workers (
    id bigint NOT NULL,
    program_id bigint NOT NULL,
    name character varying(150) NOT NULL,
    gender character varying(1),
    residence character varying(12),
    role_code character varying(1) NOT NULL,
    daily_rate numeric(18,2) DEFAULT 0 NOT NULL,
    nik character varying(20),
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT chk_workers_20 CHECK (((role_code)::text = ANY ((ARRAY['M'::character varying, 'T'::character varying, 'P'::character varying])::text[])))
);


--
-- Name: workers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.workers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: workers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.workers_id_seq OWNED BY public.workers.id;


--
-- Name: accounts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounts ALTER COLUMN id SET DEFAULT nextval('public.accounts_id_seq'::regclass);


--
-- Name: assets id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.assets ALTER COLUMN id SET DEFAULT nextval('public.assets_id_seq'::regclass);


--
-- Name: attachments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attachments ALTER COLUMN id SET DEFAULT nextval('public.attachments_id_seq'::regclass);


--
-- Name: attendances id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances ALTER COLUMN id SET DEFAULT nextval('public.attendances_id_seq'::regclass);


--
-- Name: audit_logs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs ALTER COLUMN id SET DEFAULT nextval('public.audit_logs_id_seq'::regclass);


--
-- Name: committee_members id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.committee_members ALTER COLUMN id SET DEFAULT nextval('public.committee_members_id_seq'::regclass);


--
-- Name: cost_categories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cost_categories ALTER COLUMN id SET DEFAULT nextval('public.cost_categories_id_seq'::regclass);


--
-- Name: document_sequences id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_sequences ALTER COLUMN id SET DEFAULT nextval('public.document_sequences_id_seq'::regclass);


--
-- Name: fund_tranches id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fund_tranches ALTER COLUMN id SET DEFAULT nextval('public.fund_tranches_id_seq'::regclass);


--
-- Name: honorariums id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.honorariums ALTER COLUMN id SET DEFAULT nextval('public.honorariums_id_seq'::regclass);


--
-- Name: management_budget_lines id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.management_budget_lines ALTER COLUMN id SET DEFAULT nextval('public.management_budget_lines_id_seq'::regclass);


--
-- Name: management_budget_sections id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.management_budget_sections ALTER COLUMN id SET DEFAULT nextval('public.management_budget_sections_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: payee_tax_profiles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payee_tax_profiles ALTER COLUMN id SET DEFAULT nextval('public.payee_tax_profiles_id_seq'::regclass);


--
-- Name: payees id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payees ALTER COLUMN id SET DEFAULT nextval('public.payees_id_seq'::regclass);


--
-- Name: payroll_lines id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payroll_lines ALTER COLUMN id SET DEFAULT nextval('public.payroll_lines_id_seq'::regclass);


--
-- Name: periods id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.periods ALTER COLUMN id SET DEFAULT nextval('public.periods_id_seq'::regclass);


--
-- Name: program_officials id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.program_officials ALTER COLUMN id SET DEFAULT nextval('public.program_officials_id_seq'::regclass);


--
-- Name: programs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.programs ALTER COLUMN id SET DEFAULT nextval('public.programs_id_seq'::regclass);


--
-- Name: rpd id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rpd ALTER COLUMN id SET DEFAULT nextval('public.rpd_id_seq'::regclass);


--
-- Name: rpd_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rpd_items ALTER COLUMN id SET DEFAULT nextval('public.rpd_items_id_seq'::regclass);


--
-- Name: school_users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.school_users ALTER COLUMN id SET DEFAULT nextval('public.school_users_id_seq'::regclass);


--
-- Name: schools id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schools ALTER COLUMN id SET DEFAULT nextval('public.schools_id_seq'::regclass);


--
-- Name: tax_deposits id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_deposits ALTER COLUMN id SET DEFAULT nextval('public.tax_deposits_id_seq'::regclass);


--
-- Name: tax_rule_tiers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_rule_tiers ALTER COLUMN id SET DEFAULT nextval('public.tax_rule_tiers_id_seq'::regclass);


--
-- Name: tax_rules id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_rules ALTER COLUMN id SET DEFAULT nextval('public.tax_rules_id_seq'::regclass);


--
-- Name: tax_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_types ALTER COLUMN id SET DEFAULT nextval('public.tax_types_id_seq'::regclass);


--
-- Name: transaction_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_items ALTER COLUMN id SET DEFAULT nextval('public.transaction_items_id_seq'::regclass);


--
-- Name: transaction_taxes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_taxes ALTER COLUMN id SET DEFAULT nextval('public.transaction_taxes_id_seq'::regclass);


--
-- Name: transactions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions ALTER COLUMN id SET DEFAULT nextval('public.transactions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: work_weeks id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.work_weeks ALTER COLUMN id SET DEFAULT nextval('public.work_weeks_id_seq'::regclass);


--
-- Name: workers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workers ALTER COLUMN id SET DEFAULT nextval('public.workers_id_seq'::regclass);


--
-- Name: accounts pk_accounts; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounts
    ADD CONSTRAINT pk_accounts PRIMARY KEY (id);


--
-- Name: assets pk_assets; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT pk_assets PRIMARY KEY (id);


--
-- Name: attachments pk_attachments; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attachments
    ADD CONSTRAINT pk_attachments PRIMARY KEY (id);


--
-- Name: attendances pk_attendances; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT pk_attendances PRIMARY KEY (id);


--
-- Name: audit_logs pk_audit_logs; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs
    ADD CONSTRAINT pk_audit_logs PRIMARY KEY (id);


--
-- Name: committee_members pk_committee_members; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.committee_members
    ADD CONSTRAINT pk_committee_members PRIMARY KEY (id);


--
-- Name: cost_categories pk_cost_categories; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cost_categories
    ADD CONSTRAINT pk_cost_categories PRIMARY KEY (id);


--
-- Name: document_sequences pk_document_sequences; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_sequences
    ADD CONSTRAINT pk_document_sequences PRIMARY KEY (id);


--
-- Name: fund_tranches pk_fund_tranches; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fund_tranches
    ADD CONSTRAINT pk_fund_tranches PRIMARY KEY (id);


--
-- Name: honorariums pk_honorariums; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.honorariums
    ADD CONSTRAINT pk_honorariums PRIMARY KEY (id);


--
-- Name: management_budget_lines pk_management_budget_lines; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.management_budget_lines
    ADD CONSTRAINT pk_management_budget_lines PRIMARY KEY (id);


--
-- Name: management_budget_sections pk_management_budget_sections; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.management_budget_sections
    ADD CONSTRAINT pk_management_budget_sections PRIMARY KEY (id);


--
-- Name: migrations pk_migrations; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT pk_migrations PRIMARY KEY (id);


--
-- Name: payee_tax_profiles pk_payee_tax_profiles; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payee_tax_profiles
    ADD CONSTRAINT pk_payee_tax_profiles PRIMARY KEY (id);


--
-- Name: payees pk_payees; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payees
    ADD CONSTRAINT pk_payees PRIMARY KEY (id);


--
-- Name: payroll_lines pk_payroll_lines; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payroll_lines
    ADD CONSTRAINT pk_payroll_lines PRIMARY KEY (id);


--
-- Name: periods pk_periods; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.periods
    ADD CONSTRAINT pk_periods PRIMARY KEY (id);


--
-- Name: program_officials pk_program_officials; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.program_officials
    ADD CONSTRAINT pk_program_officials PRIMARY KEY (id);


--
-- Name: programs pk_programs; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.programs
    ADD CONSTRAINT pk_programs PRIMARY KEY (id);


--
-- Name: rpd pk_rpd; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rpd
    ADD CONSTRAINT pk_rpd PRIMARY KEY (id);


--
-- Name: rpd_items pk_rpd_items; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rpd_items
    ADD CONSTRAINT pk_rpd_items PRIMARY KEY (id);


--
-- Name: school_users pk_school_users; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.school_users
    ADD CONSTRAINT pk_school_users PRIMARY KEY (id);


--
-- Name: schools pk_schools; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schools
    ADD CONSTRAINT pk_schools PRIMARY KEY (id);


--
-- Name: tax_deposits pk_tax_deposits; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_deposits
    ADD CONSTRAINT pk_tax_deposits PRIMARY KEY (id);


--
-- Name: tax_rule_tiers pk_tax_rule_tiers; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_rule_tiers
    ADD CONSTRAINT pk_tax_rule_tiers PRIMARY KEY (id);


--
-- Name: tax_rules pk_tax_rules; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_rules
    ADD CONSTRAINT pk_tax_rules PRIMARY KEY (id);


--
-- Name: tax_types pk_tax_types; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_types
    ADD CONSTRAINT pk_tax_types PRIMARY KEY (id);


--
-- Name: transaction_items pk_transaction_items; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_items
    ADD CONSTRAINT pk_transaction_items PRIMARY KEY (id);


--
-- Name: transaction_taxes pk_transaction_taxes; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_taxes
    ADD CONSTRAINT pk_transaction_taxes PRIMARY KEY (id);


--
-- Name: transactions pk_transactions; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT pk_transactions PRIMARY KEY (id);


--
-- Name: users pk_users; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT pk_users PRIMARY KEY (id);


--
-- Name: work_weeks pk_work_weeks; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.work_weeks
    ADD CONSTRAINT pk_work_weeks PRIMARY KEY (id);


--
-- Name: workers pk_workers; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workers
    ADD CONSTRAINT pk_workers PRIMARY KEY (id);


--
-- Name: accounts uq_accounts; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounts
    ADD CONSTRAINT uq_accounts UNIQUE (program_id, name);


--
-- Name: attendances uq_attendances; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT uq_attendances UNIQUE (worker_id, work_date);


--
-- Name: cost_categories uq_cost_categories_code; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cost_categories
    ADD CONSTRAINT uq_cost_categories_code UNIQUE (code);


--
-- Name: document_sequences uq_document_sequences; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_sequences
    ADD CONSTRAINT uq_document_sequences UNIQUE (program_id, doc_type, year);


--
-- Name: fund_tranches uq_fund_tranches; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fund_tranches
    ADD CONSTRAINT uq_fund_tranches UNIQUE (program_id, tranche_no);


--
-- Name: honorariums uq_honorariums; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.honorariums
    ADD CONSTRAINT uq_honorariums UNIQUE (period_id, member_id);


--
-- Name: management_budget_sections uq_mgmt_sections; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.management_budget_sections
    ADD CONSTRAINT uq_mgmt_sections UNIQUE (program_id, section);


--
-- Name: payee_tax_profiles uq_payee_tax_profiles; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payee_tax_profiles
    ADD CONSTRAINT uq_payee_tax_profiles UNIQUE (payee_id);


--
-- Name: payees uq_payees; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payees
    ADD CONSTRAINT uq_payees UNIQUE (school_id, name);


--
-- Name: payroll_lines uq_payroll_lines; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payroll_lines
    ADD CONSTRAINT uq_payroll_lines UNIQUE (work_week_id, worker_id);


--
-- Name: periods uq_periods; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.periods
    ADD CONSTRAINT uq_periods UNIQUE (program_id, year, month);


--
-- Name: program_officials uq_program_officials; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.program_officials
    ADD CONSTRAINT uq_program_officials UNIQUE (program_id, role);


--
-- Name: programs uq_programs; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.programs
    ADD CONSTRAINT uq_programs UNIQUE (school_id, name, fiscal_year);


--
-- Name: rpd uq_rpd; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rpd
    ADD CONSTRAINT uq_rpd UNIQUE (program_id, rpd_no);


--
-- Name: school_users uq_school_users; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.school_users
    ADD CONSTRAINT uq_school_users UNIQUE (school_id, user_id);


--
-- Name: schools uq_schools_npsn; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.schools
    ADD CONSTRAINT uq_schools_npsn UNIQUE (npsn);


--
-- Name: tax_rules uq_tax_rules_code; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_rules
    ADD CONSTRAINT uq_tax_rules_code UNIQUE (code);


--
-- Name: tax_types uq_tax_types_code; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_types
    ADD CONSTRAINT uq_tax_types_code UNIQUE (code);


--
-- Name: transactions uq_txn_doc_no; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT uq_txn_doc_no UNIQUE (program_id, account_id, doc_no);


--
-- Name: transaction_items uq_txn_items_line; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_items
    ADD CONSTRAINT uq_txn_items_line UNIQUE (transaction_id, line_no);


--
-- Name: transaction_taxes uq_txn_taxes; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_taxes
    ADD CONSTRAINT uq_txn_taxes UNIQUE (transaction_id, tax_type_id);


--
-- Name: users uq_users_email; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT uq_users_email UNIQUE (email);


--
-- Name: work_weeks uq_work_weeks; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.work_weeks
    ADD CONSTRAINT uq_work_weeks UNIQUE (program_id, week_no);


--
-- Name: idx_attachments_entity; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_attachments_entity ON public.attachments USING btree (entity_type, entity_id);


--
-- Name: idx_audit_entity; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_entity ON public.audit_logs USING btree (entity, entity_id);


--
-- Name: idx_audit_user; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_audit_user ON public.audit_logs USING btree (user_id);


--
-- Name: idx_mgmt_lines_section; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_mgmt_lines_section ON public.management_budget_lines USING btree (section_id);


--
-- Name: idx_rpd_items_rpd; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_rpd_items_rpd ON public.rpd_items USING btree (rpd_id, sort_order);


--
-- Name: idx_tax_deposits_masa; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_tax_deposits_masa ON public.tax_deposits USING btree (program_id, tax_type_id, masa_pajak);


--
-- Name: idx_tax_rules_lookup; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_tax_rules_lookup ON public.tax_rules USING btree (tax_type_id, is_active, valid_from);


--
-- Name: idx_txn_account_date; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_txn_account_date ON public.transactions USING btree (account_id, txn_date, seq_no);


--
-- Name: idx_txn_items_category; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_txn_items_category ON public.transaction_items USING btree (category_id);


--
-- Name: idx_txn_payee; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_txn_payee ON public.transactions USING btree (payee_id);


--
-- Name: idx_txn_program_period_cat; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_txn_program_period_cat ON public.transactions USING btree (program_id, period_id, category_id);


--
-- Name: idx_txn_taxes_deposit; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_txn_taxes_deposit ON public.transaction_taxes USING btree (deposit_id);


--
-- Name: idx_txn_transfer_group; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_txn_transfer_group ON public.transactions USING btree (transfer_group_id);


--
-- Name: transaction_items trg_items_guard; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_items_guard BEFORE INSERT OR DELETE OR UPDATE ON public.transaction_items FOR EACH ROW EXECUTE FUNCTION public.fn_items_guard();


--
-- Name: transaction_taxes trg_taxes_guard; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_taxes_guard BEFORE INSERT OR DELETE OR UPDATE ON public.transaction_taxes FOR EACH ROW EXECUTE FUNCTION public.fn_taxes_guard();


--
-- Name: transactions trg_txn_guard; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_txn_guard BEFORE INSERT OR DELETE OR UPDATE ON public.transactions FOR EACH ROW EXECUTE FUNCTION public.fn_txn_guard();


--
-- Name: transactions trg_txn_post_check; Type: TRIGGER; Schema: public; Owner: -
--

CREATE CONSTRAINT TRIGGER trg_txn_post_check AFTER INSERT OR UPDATE ON public.transactions DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION public.fn_txn_post_check();


--
-- Name: accounts accounts_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.accounts
    ADD CONSTRAINT accounts_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: assets assets_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: assets assets_transaction_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.assets
    ADD CONSTRAINT assets_transaction_item_id_foreign FOREIGN KEY (transaction_item_id) REFERENCES public.transaction_items(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: attachments attachments_uploaded_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attachments
    ADD CONSTRAINT attachments_uploaded_by_foreign FOREIGN KEY (uploaded_by) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: attendances attendances_work_week_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_work_week_id_foreign FOREIGN KEY (work_week_id) REFERENCES public.work_weeks(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: attendances attendances_worker_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.attendances
    ADD CONSTRAINT attendances_worker_id_foreign FOREIGN KEY (worker_id) REFERENCES public.workers(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: audit_logs audit_logs_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_logs
    ADD CONSTRAINT audit_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: committee_members committee_members_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.committee_members
    ADD CONSTRAINT committee_members_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: document_sequences document_sequences_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.document_sequences
    ADD CONSTRAINT document_sequences_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: rpd_items fk_rpd_items_parent; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rpd_items
    ADD CONSTRAINT fk_rpd_items_parent FOREIGN KEY (parent_id) REFERENCES public.rpd_items(id);


--
-- Name: transactions fk_transactions_reversal; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT fk_transactions_reversal FOREIGN KEY (reversal_of_id) REFERENCES public.transactions(id);


--
-- Name: fund_tranches fund_tranches_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fund_tranches
    ADD CONSTRAINT fund_tranches_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: honorariums honorariums_member_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.honorariums
    ADD CONSTRAINT honorariums_member_id_foreign FOREIGN KEY (member_id) REFERENCES public.committee_members(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: honorariums honorariums_period_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.honorariums
    ADD CONSTRAINT honorariums_period_id_foreign FOREIGN KEY (period_id) REFERENCES public.periods(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: honorariums honorariums_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.honorariums
    ADD CONSTRAINT honorariums_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: honorariums honorariums_transaction_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.honorariums
    ADD CONSTRAINT honorariums_transaction_id_foreign FOREIGN KEY (transaction_id) REFERENCES public.transactions(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: management_budget_lines management_budget_lines_section_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.management_budget_lines
    ADD CONSTRAINT management_budget_lines_section_id_foreign FOREIGN KEY (section_id) REFERENCES public.management_budget_sections(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: management_budget_sections management_budget_sections_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.management_budget_sections
    ADD CONSTRAINT management_budget_sections_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: payee_tax_profiles payee_tax_profiles_payee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payee_tax_profiles
    ADD CONSTRAINT payee_tax_profiles_payee_id_foreign FOREIGN KEY (payee_id) REFERENCES public.payees(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: payees payees_school_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payees
    ADD CONSTRAINT payees_school_id_foreign FOREIGN KEY (school_id) REFERENCES public.schools(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: payroll_lines payroll_lines_transaction_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payroll_lines
    ADD CONSTRAINT payroll_lines_transaction_id_foreign FOREIGN KEY (transaction_id) REFERENCES public.transactions(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: payroll_lines payroll_lines_work_week_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payroll_lines
    ADD CONSTRAINT payroll_lines_work_week_id_foreign FOREIGN KEY (work_week_id) REFERENCES public.work_weeks(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: payroll_lines payroll_lines_worker_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payroll_lines
    ADD CONSTRAINT payroll_lines_worker_id_foreign FOREIGN KEY (worker_id) REFERENCES public.workers(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: periods periods_closed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.periods
    ADD CONSTRAINT periods_closed_by_foreign FOREIGN KEY (closed_by) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: periods periods_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.periods
    ADD CONSTRAINT periods_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: program_officials program_officials_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.program_officials
    ADD CONSTRAINT program_officials_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: programs programs_school_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.programs
    ADD CONSTRAINT programs_school_id_foreign FOREIGN KEY (school_id) REFERENCES public.schools(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: rpd_items rpd_items_rpd_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rpd_items
    ADD CONSTRAINT rpd_items_rpd_id_foreign FOREIGN KEY (rpd_id) REFERENCES public.rpd(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: rpd rpd_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rpd
    ADD CONSTRAINT rpd_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: rpd rpd_tranche_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rpd
    ADD CONSTRAINT rpd_tranche_id_foreign FOREIGN KEY (tranche_id) REFERENCES public.fund_tranches(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: school_users school_users_school_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.school_users
    ADD CONSTRAINT school_users_school_id_foreign FOREIGN KEY (school_id) REFERENCES public.schools(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: school_users school_users_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.school_users
    ADD CONSTRAINT school_users_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: tax_deposits tax_deposits_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_deposits
    ADD CONSTRAINT tax_deposits_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: tax_deposits tax_deposits_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_deposits
    ADD CONSTRAINT tax_deposits_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: tax_deposits tax_deposits_tax_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_deposits
    ADD CONSTRAINT tax_deposits_tax_type_id_foreign FOREIGN KEY (tax_type_id) REFERENCES public.tax_types(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: tax_rule_tiers tax_rule_tiers_rule_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_rule_tiers
    ADD CONSTRAINT tax_rule_tiers_rule_id_foreign FOREIGN KEY (rule_id) REFERENCES public.tax_rules(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: tax_rules tax_rules_tax_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tax_rules
    ADD CONSTRAINT tax_rules_tax_type_id_foreign FOREIGN KEY (tax_type_id) REFERENCES public.tax_types(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transaction_items transaction_items_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_items
    ADD CONSTRAINT transaction_items_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.cost_categories(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transaction_items transaction_items_rpd_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_items
    ADD CONSTRAINT transaction_items_rpd_item_id_foreign FOREIGN KEY (rpd_item_id) REFERENCES public.rpd_items(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transaction_items transaction_items_transaction_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_items
    ADD CONSTRAINT transaction_items_transaction_id_foreign FOREIGN KEY (transaction_id) REFERENCES public.transactions(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: transaction_taxes transaction_taxes_deposit_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_taxes
    ADD CONSTRAINT transaction_taxes_deposit_id_foreign FOREIGN KEY (deposit_id) REFERENCES public.tax_deposits(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transaction_taxes transaction_taxes_overridden_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_taxes
    ADD CONSTRAINT transaction_taxes_overridden_by_foreign FOREIGN KEY (overridden_by) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transaction_taxes transaction_taxes_rule_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_taxes
    ADD CONSTRAINT transaction_taxes_rule_id_foreign FOREIGN KEY (rule_id) REFERENCES public.tax_rules(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transaction_taxes transaction_taxes_tax_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_taxes
    ADD CONSTRAINT transaction_taxes_tax_type_id_foreign FOREIGN KEY (tax_type_id) REFERENCES public.tax_types(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transaction_taxes transaction_taxes_transaction_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transaction_taxes
    ADD CONSTRAINT transaction_taxes_transaction_id_foreign FOREIGN KEY (transaction_id) REFERENCES public.transactions(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: transactions transactions_account_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_account_id_foreign FOREIGN KEY (account_id) REFERENCES public.accounts(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transactions transactions_approved_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_approved_by_foreign FOREIGN KEY (approved_by) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transactions transactions_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.cost_categories(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transactions transactions_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transactions transactions_payee_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_payee_id_foreign FOREIGN KEY (payee_id) REFERENCES public.payees(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transactions transactions_period_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_period_id_foreign FOREIGN KEY (period_id) REFERENCES public.periods(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: transactions transactions_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transactions
    ADD CONSTRAINT transactions_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: work_weeks work_weeks_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.work_weeks
    ADD CONSTRAINT work_weeks_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: workers workers_program_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.workers
    ADD CONSTRAINT workers_program_id_foreign FOREIGN KEY (program_id) REFERENCES public.programs(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--

\unrestrict KwLmbv5kIKzzeBbhgCx5RibfgnbqMDFG0Pqwuv2E5yOGeSe0cHzngNT6H9fXH9T

