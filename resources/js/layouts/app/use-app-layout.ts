import { provide, inject, type Ref } from "vue";

export const AppLayoutContextKey = Symbol("AppLayoutContextKey");

export type AppBreadcrumb = {
    text: string;
    url?: string;
};

export type AppLayoutParams = {
    breadcrumbs: Ref<AppBreadcrumb[]>;
    setPageBreadcrumbs: (breadcrumbs: AppBreadcrumb[]) => void;
};

export const useAppLayout = (): AppLayoutParams => {
    return inject<AppLayoutParams>(AppLayoutContextKey)!;
};

export const provideAppLayout = (params: AppLayoutParams) => {
    provide<AppLayoutParams>(AppLayoutContextKey, params);
};
