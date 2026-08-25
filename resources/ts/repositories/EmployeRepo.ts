import { api } from "../modules/useFetch";
import { InputConfig, IEmployee } from "../Interfaces";
import { PrimeInputs, globalProps, selectOption } from "@/modules/PrimeInputs";
import * as yup from "yup";
const baseURL = "employes";

export default {
   index() {
      return api.get<IEmployee[]>(`${baseURL}`);
   },
   showByOrganization(organization_id: string) {
      return api.get<IEmployee[]>(`${baseURL}/show/${organization_id}`);
   },
   show(id: number) {
      return api.get<IEmployee>(`${baseURL}/${id}`);
   },
   store(formData: IEmployee, organization_id: string) {
      return api.post<IEmployee>(`${baseURL}`, { ...formData, organization_id });
   },
   update(id: number, formData: any) {
      return api.put<IEmployee>(`${baseURL}/${id}`, formData);
   },
   destroy(id: number | undefined) {
      return api.delete(`${baseURL}/${id}`);
   },

   inputs: (organization_id: string) =>
      [
         {
            component: PrimeInputs["InputText"],
            name: "name",
            placeholder: "F.I.Sh",
            props: globalProps,
            schema: yup.string().trim().required("Majburiy maydon!"),
            class: ["mb-4"],
         },
         {
            component: PrimeInputs["InputNumber"],
            name: "razryad",
            placeholder: "Razryad",
            props: globalProps,
            schema: yup.string().trim().required("Majburiy maydon!"),
            class: ["mb-4"],
         },
         {
            component: PrimeInputs["DatePicker"],
            name: "job_start_at",
            placeholder: "Ishga kirgan kuni",
            props: { ...globalProps, dateFormat: "yy-mm-dd" },
            schema: yup.date().required("Majburiy maydon!"),
            class: ["mb-4"],
         },
         {
            component: PrimeInputs["InputText"],
            name: "table",
            placeholder: "Tabel raqami",
            props: globalProps,
            schema: yup.string().trim().required("Majburiy maydon!"),
            class: ["mb-4"],
         },
         {
            component: PrimeInputs["MultiSelect"],
            name: "transport_lists",
            placeholder: "Qurilma modeli",
            generateProps: async function () {
               const { data } = await api.get("transport-lists/show/" + organization_id);
               this.props = selectOption(data, "name");
            },
            schema: yup.array().of(yup.number()).required("Majburiy maydon!"),
            class: ["mb-4"],
         },
      ] as InputConfig[],

   columns: [
      {
         field: "name",
         header: "F.I.Sh",
      },
      {
         field: "razryad",
         header: "Razryad",
      },
      {
         field: "table",
         header: "Tabel raqami",
      },
      {
         field: "job_start_at",
         header: "Ishga kirgan kuni",
      },
      {
         field: "transport_lists",
         header: "Qurilma modeli",
         render: (row: any) => row.transport_lists.map((t: any) => t.transport_list.name),
      },
   ],
   filterFields: ["name", "table"],
};
