export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type PermissionsMap = {
    view_produtos?: boolean;
    create_produtos?: boolean;
    edit_produtos?: boolean;
    delete_produtos?: boolean;
    manage_promocoes?: boolean;
    view_estoque?: boolean;
    add_estoque_entrada?: boolean;
    add_estoque_perda?: boolean;
    manage_lotes?: boolean;
    operate_pdv?: boolean;
    cancel_venda?: boolean;
    apply_custom_discount?: boolean;
    view_relatorio_vendas?: boolean;
    view_relatorio_estoque?: boolean;
    manage_users?: boolean;
    manage_roles?: boolean;
    manage_permissions?: boolean;
    view_auditoria?: boolean;
    [key: string]: boolean | undefined;
};

export type Auth = {
    user: User;
    roles: string[];
    is_admin: boolean;
    can: PermissionsMap;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
