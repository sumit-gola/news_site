export type Permission = {
    id: number;
    name: string;
    display_name: string;
    group: string | null;
};

export type Role = {
    id: number;
    name: string;
    display_name: string;
    description: string | null;
    color: string;
    permissions?: Permission[];
    users_count?: number;
};

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    status: 'active' | 'inactive';
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    roles?: Role[];
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

export type Category = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    parent_id: number | null;
    color: string;
    icon: string | null;
    order: number;
    is_active: boolean;
    created_at: string;
    updated_at: string;
    children?: Category[];
    parent?: Category | null;
};

export type Tag = {
    id: number;
    name: string;
    slug: string;
};

export type ArticleMeta = {
    language?: string | null;
    noindex?: boolean;
    image_alt?: string | null;
    id: number;
    article_id: number;
    meta_title: string | null;
    meta_description: string | null;
    meta_keywords: string | null;
    og_image: string | null;
    canonical_url: string | null;
    read_time: number | null;
    word_count: number | null;
};

export type ArticlePermissions = {
    view: boolean;
    update: boolean;
    delete: boolean;
    submit: boolean;
    approve: boolean;
    reject: boolean;
    publish: boolean;
};

export type PageSeoMeta = {
    meta_title: string | null;
    meta_description: string | null;
    meta_keywords: string | null;
    og_image: string | null;
    canonical_url: string | null;
};

export type Page = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content: string | null;
    featured_image: string | null;
    featured_image_url: string | null;
    category_id: number | null;
    category?: Category | null;
    user_id: number;
    author?: User | null;
    status: 'draft' | 'published';
    template: 'default' | 'full-width' | 'landing';
    published_at: string | null;
    show_in_menu: boolean;
    is_featured: boolean;
    noindex: boolean;
    seo_meta: PageSeoMeta | null;
    order: number;
    views: number;
    created_at: string;
    updated_at: string;
};

export type Article = {
    variants?: import('@/components/public/NewsImage').Variants | null;
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content: string;
    user_id: number;
    author?: User;
    author_slug?: string | null;
    language?: string | null;
    thumbnail?: string | null;
    thumbnail_url?: string | null;
    featured_image: string | null;
    featured_image_url?: string | null;
    status: 'draft' | 'pending' | 'published' | 'rejected';
    views: number;
    published_at: string | null;
    created_at: string;
    updated_at: string;
    categories?: Category[];
    tags?: Tag[];
    meta?: ArticleMeta | null;
    permissions?: ArticlePermissions;
};

export type ArticleCard = Pick<Article, 'variants' |
    'id' | 'title' | 'slug' | 'excerpt' | 'featured_image_url' | 'views' | 'published_at' | 'updated_at'
> & {
    author?: Pick<User, 'id' | 'name'> | null;
    categories?: Pick<Category, 'id' | 'name' | 'color' | 'slug'>[];
    meta?: Pick<ArticleMeta, 'read_time'> | null;
};

export type ArticleListItem = Pick<Article,
    'id' | 'title' | 'slug' | 'excerpt' | 'thumbnail_url' | 'featured_image_url' | 'status' |
    'views' | 'published_at' | 'updated_at' | 'permissions'
> & {
    author?: Pick<User, 'id' | 'name'> | null;
    categories?: Pick<Category, 'id' | 'name'>[];
    tags?: Pick<Tag, 'id' | 'name'>[];
    meta?: Pick<ArticleMeta, 'read_time' | 'word_count'> | null;
};
