import yup from "yup";
import { Component } from "vue";

export interface IOrganization {
   name: string;
   short_name: string;
   transports: ITransport[];
   success: any[];
   boss_success?: IBossSuccess[];
   can_success?: boolean;
   can_change?: boolean;
   transport_types: ITransportType[];
   id: number;
}

export interface IBossProfession {
   id: number;
   name: string;
   count: number;
   is_active: boolean;
   sort: number;
   can_success?: boolean;
}

export interface IBossSuccess {
   id: number;
   user_id: number;
   boss_profession_id: number;
   organization_id: number;
   month: string;
   state: boolean;
   created_at: string;
   user: { id: number; name: string };
}

export interface IMonthSummary {
   month: number; // 1..12 — hisobot oyi (oldingi oyning 25-sanasidan shu oyning 24-sanasigacha)
   state: "past" | "current" | "future" | "nodata";
   total: number;
   closed: number;
   mine: number; // joriy foydalanuvchidan kutilayotgan tasdiqlar
}

export interface IYearSummary {
   year: number;
   current: string; // "Y-m"
   months: IMonthSummary[];
   prev_year_mine: number;
}

export interface ITransport {
   organization_id: number;
   garage_number: number;
   transport_list: ITransportList;
   transport_list_id: number;
   smena_id: number;
   start_smena_day: string;
   groups: IGroup[];
   smena: ISmena;
   id?: number;
}

export interface ITransportList {
   name: string;
   short_name: string;
   employes: IEmployee[];
   transport_type_id: number;

   transports: ITransport[];
   transport_type: ITransportType;
   id?: number;
}

export interface ITransportType {
   name: string;
   short_name: string;
   organization_id: number;
   lavozims: ILavozim[];
   id?: number;
}

export interface IChange {
   name: string;
   short_name: string;
   id?: number;
}

export interface ITab {
   title: string;
   key: any;
   content: ITransport[];
}

export interface ILavozim {
   name: string;
   short_name: string;
   transport_type_id: number;
}

export interface IGroup {
   id?: number;
   employe_id: number;
   employe: IEmployee;
   change_id: number;
   change: IChange;
   transport_id: number;
   transport?: ITransport;
   lavozim_id: number;
   lavozim: ILavozim;
}

export interface ISmena {
   id?: number;
   name: string;
   formula: {
      first: any;
      second: any;
   };
}

export interface IProps {
   [key: string]: unknown;
}

export interface InputConfig {
   component: Component;
   props: IProps | null;
   generateProps?: () => Promise<void>;
   name: string;
   placeholder?: string;
   schema: yup.AnySchema;
   class?: string[];
   value?: string | number | boolean | null | undefined;
}

export interface IEmployee {
   name: string;
   table: string;
   razryad: string;
   transport_list_id: number;
   transport_list: ITransportList;
   id?: number;
   job_start_at?: number;
}

export interface ILavozim {
   name: string;
   transport_type_id: number;
   transport_type: ITransportType;
   id?: number;
}

export interface IOrganizationRole {
   organization_id: number;
   can_change: number;
   can_success: number;
   organization: IOrganization;
}

export interface IUser {
   id: number;
   organization_roles: IOrganizationRole[];
   success_roles: Array<{ id: number; boss_profession: { id: number } }>;
   name: string;
   login: string;
   role: number;
   phone: string;
}
