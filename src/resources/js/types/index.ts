import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash?: { success?: string; error?: string };
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    role: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

export interface PaginatorLinks {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginator<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginatorLinks[];
}

export interface Category {
    id: number;
    name: string;
    books_count?: number;
    created_at: string;
    updated_at: string;
}

export interface Book {
    id: number;
    code: string;
    title: string;
    author: string;
    publisher: string | null;
    year: number | null;
    stock: number;
    category_id: number;
    category?: Pick<Category, 'id' | 'name'>;
    created_at: string;
    updated_at: string;
}

export interface Member {
    id: number;
    code: string;
    name: string;
    email: string | null;
    phone: string | null;
    address: string | null;
    created_at: string;
    updated_at: string;
}

export interface Loan {
    id: number;
    member_id: number;
    book_id: number;
    borrowed_at: string;
    due_at: string;
    returned_at: string | null;
    status: string;
    fine_amount: number;
    member?: Pick<Member, 'id' | 'code' | 'name'>;
    book?: Pick<Book, 'id' | 'code' | 'title'>;
    created_at: string;
    updated_at: string;
}

export interface RekapLoanRow {
    date: string;        // YYYY-MM-DD
    total_loans: number;
}

export interface RekapFineRow {
    date: string;        // YYYY-MM-DD
    total_fines: number;
}
