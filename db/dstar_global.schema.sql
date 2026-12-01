--
-- PostgreSQL database dump
--

-- Dumped from database version 13.5
-- Dumped by pg_dump version 13.5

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
-- Name: command_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.command_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
    CYCLE;


ALTER TABLE public.command_seq OWNER TO postgres;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: sync_gip; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.sync_gip (
    zonerp_cs character(8) NOT NULL,
    last_mod_time timestamp without time zone NOT NULL,
    mod_date timestamp without time zone DEFAULT now() NOT NULL,
    reg_date timestamp without time zone DEFAULT now() NOT NULL,
    zonerp_ipaddr inet NOT NULL,
    del_flg boolean DEFAULT false NOT NULL
);


ALTER TABLE public.sync_gip OWNER TO postgres;

--
-- Name: TABLE sync_gip; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON TABLE public.sync_gip IS 'Sync Global IP address table';


--
-- Name: COLUMN sync_gip.zonerp_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_gip.zonerp_cs IS 'zone repetar call sign';


--
-- Name: COLUMN sync_gip.last_mod_time; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_gip.last_mod_time IS 'last modify date for sync';


--
-- Name: COLUMN sync_gip.mod_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_gip.mod_date IS 'modify date for db';


--
-- Name: COLUMN sync_gip.reg_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_gip.reg_date IS 'regist date for db';


--
-- Name: COLUMN sync_gip.zonerp_ipaddr; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_gip.zonerp_ipaddr IS 'zone repetar IP Address';


--
-- Name: COLUMN sync_gip.del_flg; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_gip.del_flg IS 'delete flag';


--
-- Name: sync_mng; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.sync_mng (
    target_cs character(8) NOT NULL,
    last_mod_time timestamp without time zone NOT NULL,
    mod_date timestamp without time zone DEFAULT now() NOT NULL,
    reg_date timestamp without time zone DEFAULT now() NOT NULL,
    pc_hostname character varying(128) NOT NULL,
    arearp_cs character(8) NOT NULL,
    zonerp_cs character(8) NOT NULL,
    user_cs character(8) NOT NULL,
    regist_rp_cs character(8) NOT NULL,
    pc_ipaddr inet NOT NULL,
    del_flg boolean DEFAULT false NOT NULL
);


ALTER TABLE public.sync_mng OWNER TO postgres;

--
-- Name: TABLE sync_mng; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON TABLE public.sync_mng IS 'Sync_Terminal management table';


--
-- Name: COLUMN sync_mng.target_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.target_cs IS 'target call sign';


--
-- Name: COLUMN sync_mng.last_mod_time; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.last_mod_time IS 'last modify date for sync';


--
-- Name: COLUMN sync_mng.mod_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.mod_date IS 'modify date for db';


--
-- Name: COLUMN sync_mng.reg_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.reg_date IS 'regist date for db';


--
-- Name: COLUMN sync_mng.pc_hostname; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.pc_hostname IS 'pc hostname';


--
-- Name: COLUMN sync_mng.arearp_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.arearp_cs IS 'area repetar call sign';


--
-- Name: COLUMN sync_mng.zonerp_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.zonerp_cs IS 'zone repetar call sign';


--
-- Name: COLUMN sync_mng.user_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.user_cs IS 'user repetar call sign';


--
-- Name: COLUMN sync_mng.regist_rp_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.regist_rp_cs IS 'regist zone repetar call sign';


--
-- Name: COLUMN sync_mng.pc_ipaddr; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.pc_ipaddr IS 'ip address';


--
-- Name: COLUMN sync_mng.del_flg; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_mng.del_flg IS 'delete flag';


--
-- Name: sync_rip; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.sync_rip (
    user_cs character(8) NOT NULL,
    regist_rp_cs character(8) NOT NULL,
    last_mod_time timestamp without time zone NOT NULL,
    mod_date timestamp without time zone DEFAULT now() NOT NULL,
    reg_date timestamp without time zone DEFAULT now() NOT NULL,
    start_ipaddr inet NOT NULL,
    del_flg boolean DEFAULT false NOT NULL
);


ALTER TABLE public.sync_rip OWNER TO postgres;

--
-- Name: TABLE sync_rip; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON TABLE public.sync_rip IS 'Sync Reserve IP Address table';


--
-- Name: COLUMN sync_rip.user_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_rip.user_cs IS 'user repetar call sign';


--
-- Name: COLUMN sync_rip.regist_rp_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_rip.regist_rp_cs IS 'regist zone repetar call sign';


--
-- Name: COLUMN sync_rip.last_mod_time; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_rip.last_mod_time IS 'last modify date for sync';


--
-- Name: COLUMN sync_rip.mod_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_rip.mod_date IS 'modify date for db';


--
-- Name: COLUMN sync_rip.reg_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_rip.reg_date IS 'regist date for db';


--
-- Name: COLUMN sync_rip.start_ipaddr; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_rip.start_ipaddr IS 'start ip address';


--
-- Name: COLUMN sync_rip.del_flg; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.sync_rip.del_flg IS 'delete flag';


--
-- Name: unsync_gip; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.unsync_gip (
    zonerp_cs character(8) NOT NULL,
    mod_date timestamp without time zone DEFAULT now() NOT NULL,
    reg_date timestamp without time zone DEFAULT now() NOT NULL,
    synchro_time timestamp without time zone NOT NULL,
    allow_flg boolean DEFAULT true NOT NULL,
    dbupdate_allow_flg boolean DEFAULT false NOT NULL
);


ALTER TABLE public.unsync_gip OWNER TO postgres;

--
-- Name: TABLE unsync_gip; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON TABLE public.unsync_gip IS 'Unsync Global IP address table';


--
-- Name: COLUMN unsync_gip.zonerp_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_gip.zonerp_cs IS 'zone repetar call sign';


--
-- Name: COLUMN unsync_gip.mod_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_gip.mod_date IS 'modify date for db';


--
-- Name: COLUMN unsync_gip.reg_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_gip.reg_date IS 'regist date for db';


--
-- Name: COLUMN unsync_gip.synchro_time; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_gip.synchro_time IS 'last modify date for sync';


--
-- Name: COLUMN unsync_gip.allow_flg; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_gip.allow_flg IS 'allow flg';


--
-- Name: COLUMN unsync_gip.dbupdate_allow_flg; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_gip.dbupdate_allow_flg IS 'flg of allow update for db';


--
-- Name: unsync_mng; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.unsync_mng (
    target_cs character(8) NOT NULL,
    receive_time timestamp without time zone NOT NULL,
    mod_date timestamp without time zone DEFAULT now() NOT NULL,
    reg_date timestamp without time zone DEFAULT now() NOT NULL,
    blacklist_flg boolean DEFAULT false NOT NULL
);


ALTER TABLE public.unsync_mng OWNER TO postgres;

--
-- Name: TABLE unsync_mng; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON TABLE public.unsync_mng IS 'Unsync_Terminal management table';


--
-- Name: COLUMN unsync_mng.target_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_mng.target_cs IS 'target call sign';


--
-- Name: COLUMN unsync_mng.receive_time; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_mng.receive_time IS 'if location information changed,time changed';


--
-- Name: COLUMN unsync_mng.mod_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_mng.mod_date IS 'modify date for db';


--
-- Name: COLUMN unsync_mng.reg_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_mng.reg_date IS 'regist date for db';


--
-- Name: COLUMN unsync_mng.blacklist_flg; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_mng.blacklist_flg IS 'blacklist flag';


--
-- Name: unsync_multicast_mng; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.unsync_multicast_mng (
    multicast_cs character(8) NOT NULL,
    mod_date timestamp without time zone DEFAULT now() NOT NULL,
    reg_date timestamp without time zone DEFAULT now() NOT NULL,
    arearp_cs_1 character(8),
    arearp_cs_2 character(8),
    arearp_cs_3 character(8),
    arearp_cs_4 character(8),
    arearp_cs_5 character(8),
    arearp_cs_6 character(8),
    arearp_cs_7 character(8),
    arearp_cs_8 character(8),
    arearp_cs_9 character(8),
    arearp_cs_10 character(8)
);


ALTER TABLE public.unsync_multicast_mng OWNER TO postgres;

--
-- Name: TABLE unsync_multicast_mng; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON TABLE public.unsync_multicast_mng IS 'unsync_Multicast Management table';


--
-- Name: COLUMN unsync_multicast_mng.multicast_cs; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.multicast_cs IS 'multicast call sign';


--
-- Name: COLUMN unsync_multicast_mng.mod_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.mod_date IS 'modify date for db';


--
-- Name: COLUMN unsync_multicast_mng.reg_date; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.reg_date IS 'regist date for db';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_1; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_1 IS 'area repetar call sign1';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_2; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_2 IS 'area repetar call sign2';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_3; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_3 IS 'area repetar call sign3';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_4; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_4 IS 'area repetar call sign4';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_5; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_5 IS 'area repetar call sign5';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_6; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_6 IS 'area repetar call sign6';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_7; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_7 IS 'area repetar call sign7';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_8; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_8 IS 'area repetar call sign8';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_9; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_9 IS 'area repetar call sign9';


--
-- Name: COLUMN unsync_multicast_mng.arearp_cs_10; Type: COMMENT; Schema: public; Owner: postgres
--

COMMENT ON COLUMN public.unsync_multicast_mng.arearp_cs_10 IS 'area repetar call sign10';


--
-- Name: unsync_user_claim; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.unsync_user_claim (
    id integer NOT NULL,
    user_id text NOT NULL,
    claim_type text,
    claim_value text
);


ALTER TABLE public.unsync_user_claim OWNER TO postgres;

--
-- Name: unsync_user_claim_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

ALTER TABLE public.unsync_user_claim ALTER COLUMN id ADD GENERATED BY DEFAULT AS IDENTITY (
    SEQUENCE NAME public.unsync_user_claim_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: unsync_user_mng; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.unsync_user_mng (
    id text NOT NULL,
    user_cs text,
    trim_user_cs character varying(256),
    normalized_user_cs character varying(256),
    mod_date timestamp without time zone DEFAULT now(),
    reg_date timestamp without time zone DEFAULT now(),
    e_mail character varying(256),
    normalized_e_mail character varying(256),
    password text,
    user_name text,
    admin_flg boolean DEFAULT false NOT NULL,
    regist_flg boolean DEFAULT false NOT NULL,
    e_mail_confirmed boolean NOT NULL,
    type integer NOT NULL,
    security_stamp text,
    concurrency_stamp text,
    lockout_end timestamp with time zone,
    lockout_enabled boolean NOT NULL,
    access_failed_count integer NOT NULL
);


ALTER TABLE public.unsync_user_mng OWNER TO postgres;

--
-- Name: unsync_user_claim PK_unsync_user_claim; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unsync_user_claim
    ADD CONSTRAINT "PK_unsync_user_claim" PRIMARY KEY (id);


--
-- Name: unsync_user_mng PK_unsync_user_mng; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unsync_user_mng
    ADD CONSTRAINT "PK_unsync_user_mng" PRIMARY KEY (id);


--
-- Name: sync_gip pk_sync_gip; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sync_gip
    ADD CONSTRAINT pk_sync_gip PRIMARY KEY (zonerp_cs);


--
-- Name: sync_mng pk_sync_mng; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sync_mng
    ADD CONSTRAINT pk_sync_mng PRIMARY KEY (target_cs);


--
-- Name: sync_rip pk_sync_rip; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sync_rip
    ADD CONSTRAINT pk_sync_rip PRIMARY KEY (user_cs, regist_rp_cs);


--
-- Name: unsync_gip pk_unsync_gip; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unsync_gip
    ADD CONSTRAINT pk_unsync_gip PRIMARY KEY (zonerp_cs);


--
-- Name: unsync_mng pk_unsync_mng; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unsync_mng
    ADD CONSTRAINT pk_unsync_mng PRIMARY KEY (target_cs);


--
-- Name: unsync_multicast_mng pk_unsync_multicast_mng; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.unsync_multicast_mng
    ADD CONSTRAINT pk_unsync_multicast_mng PRIMARY KEY (multicast_cs);


--
-- Name: sync_rip sync_rip_start_ipaddr_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sync_rip
    ADD CONSTRAINT sync_rip_start_ipaddr_key UNIQUE (start_ipaddr);


--
-- Name: CallSignIndex; Type: INDEX; Schema: public; Owner: postgres
--

CREATE UNIQUE INDEX "CallSignIndex" ON public.unsync_user_mng USING btree (normalized_user_cs);


--
-- Name: EmailIndex; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "EmailIndex" ON public.unsync_user_mng USING btree (normalized_e_mail);


--
-- Name: IX_unsync_user_claim_user_id; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX "IX_unsync_user_claim_user_id" ON public.unsync_user_claim USING btree (user_id);


--
-- Name: ie1_sync_gip; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX ie1_sync_gip ON public.sync_gip USING btree (last_mod_time);


--
-- Name: ie1_sync_mng; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX ie1_sync_mng ON public.sync_mng USING btree (user_cs, regist_rp_cs);


--
-- Name: ie1_sync_rip; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX ie1_sync_rip ON public.sync_rip USING btree (last_mod_time);


--
-- Name: ie2_sync_mng; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX ie2_sync_mng ON public.sync_mng USING btree (pc_hostname);


--
-- Name: ie3_sync_mng; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX ie3_sync_mng ON public.sync_mng USING btree (last_mod_time);


--
-- PostgreSQL database dump complete
--

