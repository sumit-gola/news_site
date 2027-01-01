import NewsThumbnail from '@/components/public/NewsThumbnail';
import { Head, Link, usePage } from '@inertiajs/react';
import { Clock, Eye, Calendar, User, Tag, ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import ShareButtons from '@/components/public/ShareButtons';
import CommentSection, { type CommentItem } from '@/components/comments/CommentSection';
import PublicLayout from '@/layouts/public-layout';
import type { Article, ArticleCard, Category } from '@/types';

type RelatedArticle = Pick<ArticleCard, 'id' | 'title' | 'slug' | 'featured_image_url' | 'published_at' | 'categories'>;

interface Props {
    whatsappUrl: string;
    preview: { title: string; description: string; image: string; imageInfo?: { width: number; height: number; type: string } | null; url: string; site: string };
    article: Article;
    related: RelatedArticle[];
    trending: Pick<ArticleCard, 'id' | 'title' | 'slug'>[];
    comments: CommentItem[];
    commentsCount: number;
}

function timeAgo(date: string) {
    const diff = Date.now() - new Date(date).getTime();
    const mins = Math.floor(diff / 60000);
    if (mins < 60) return `${mins}m ago`;
    const hrs = Math.floor(mins / 60);
    if (hrs < 24) return `${hrs}h ago`;
    return new Date(date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

function CategoryBadge({ category }: { category: Pick<Category, 'name' | 'slug' | 'color'> }) {
    return (
        <Link
            href={`/category/${category.slug}`}
            className="inline-block rounded px-2.5 py-0.5 text-xs font-bold uppercase tracking-wide text-white transition hover:opacity-80"
            style={{ backgroundColor: category.color ?? '#6366f1' }}
        >
            {category.name}
        </Link>
    );
}

function RelatedCard({ article }: { article: RelatedArticle }) {
    const cat = article.categories?.[0];
    return (
        <Link href={`/news/${article.slug}`} className="group block">
            <div className="overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-800">
                <NewsThumbnail src={article.featured_image_url} alt={article.title} loading="lazy" decoding="async" className="h-36 w-full object-cover transition duration-300 group-hover:scale-105" />
            </div>
            {cat && <div className="mt-2"><CategoryBadge category={cat} /></div>}
            <h4 className="mt-1.5 line-clamp-2 text-sm font-semibold leading-snug transition group-hover:text-red-600 dark:group-hover:text-red-400">
                {article.title}
            </h4>
            {article.published_at && (
                <p className="mt-1 text-xs text-gray-400">{timeAgo(article.published_at)}</p>
            )}
        </Link>
    );
}

export default function ArticleShow({ whatsappUrl, preview, article, related, trending, comments, commentsCount }: Props) {
    const { navCategories } = usePage<{ navCategories: Category[] }>().props;
    const readTime  = article.meta?.read_time ?? Math.max(1, Math.ceil(article.content.split(' ').length / 200));
    const wordCount = article.meta?.word_count ?? article.content.split(' ').length;
    const bookmarkKey = `bookmark:${article.id}`;
    const [bookmarked, setBookmarked] = useState<boolean>(() => {
        if (typeof window === 'undefined') return false;
        return localStorage.getItem(bookmarkKey) === '1';
    });

    const toggleBookmark = () => {
        const next = !bookmarked;
        setBookmarked(next);
        if (typeof window !== 'undefined') {
            localStorage.setItem(bookmarkKey, next ? '1' : '0');
        }
    };

    return (
        <PublicLayout>
            <Head title={preview.title}>
                {article.meta?.meta_description ? (
                    <meta name="description" content={article.meta.meta_description} />
                ) : undefined}
                {article.meta?.meta_keywords ? (
                    <meta name="keywords" content={article.meta.meta_keywords} />
                ) : undefined}
                {article.meta?.canonical_url ? (
                    <link rel="canonical" href={article.meta.canonical_url} />
                ) : undefined}
                <meta property="og:type" content="article" />
                <meta property="og:site_name" content={preview.site} />
                <meta property="og:title" content={preview.title} />
                <meta property="og:description" content={preview.description} />
                <meta property="og:url" content={preview.url} />
                <meta property="og:image" content={preview.image} />
                {preview.imageInfo && <meta property="og:image:type" content={preview.imageInfo.type} />}
                {preview.imageInfo && <meta property="og:image:width" content={String(preview.imageInfo.width)} />}
                {preview.imageInfo && <meta property="og:image:height" content={String(preview.imageInfo.height)} />}
                <link rel="image_src" href={preview.image} />
                <meta property="og:image:alt" content={article.title} />
                <meta name="twitter:card" content="summary_large_image" />
                <meta name="twitter:title" content={preview.title} />
                <meta name="twitter:description" content={preview.description} />
                <meta name="twitter:image" content={preview.image} />
                {article.published_at ? (
                    <meta property="article:published_time" content={article.published_at} />
                ) : undefined}
            </Head>

            <div className="mx-auto max-w-7xl px-4 py-8">
                <div className="grid gap-10 lg:grid-cols-3">
                    {/* ── Main content ────────────────────────────────────── */}
                    <article className="min-w-0 lg:col-span-2">
                        {/* Breadcrumb */}
                        <div className="mb-4 flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400">
                            <Link href="/" className="transition hover:text-red-600">Home</Link>
                            {article.categories?.[0] && (
                                <>
                                    <span>/</span>
                                    <Link href={`/category/${article.categories[0].slug}`} className="transition hover:text-red-600">
                                        {article.categories[0].name}
                                    </Link>
                                </>
                            )}
                        </div>

                        {/* Categories */}
                        {article.categories && article.categories.length > 0 && (
                            <div className="mb-3 flex flex-wrap gap-2">
                                {article.categories.map((cat) => (
                                    <CategoryBadge key={cat.id} category={cat} />
                                ))}
                            </div>
                        )}

                        {/* Featured Image — above heading */}
                        {article.featured_image_url && (
                            <div className="mb-5 overflow-hidden rounded-xl">
                                <img
                                    src={article.featured_image_url}
                                    fetchPriority="high"
                                    alt={article.title}
                                    className="w-full object-cover"
                                />
                            </div>
                        )}

                        {/* Title */}
                        <h1 className="text-2xl font-black leading-tight text-gray-900 dark:text-white md:text-4xl md:leading-tight">
                            {article.title}
                        </h1>

                        {/* Meta */}
                        <div className="mt-4 flex flex-wrap items-center gap-4 border-b border-gray-200 pb-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            {article.author && (
                                <span className="flex items-center gap-1.5">
                                    <User className="size-4" />
                                    <strong className="text-gray-700 dark:text-gray-300">{article.author.name}</strong>
                                </span>
                            )}
                            {article.published_at && (
                                <span className="flex items-center gap-1.5">
                                    <Calendar className="size-4" />
                                    {new Date(article.published_at).toLocaleDateString('en-US', {
                                        month: 'long', day: 'numeric', year: 'numeric',
                                    })}
                                </span>
                            )}
                            <span className="flex items-center gap-1.5">
                                <Clock className="size-4" />
                                {readTime} min read · {wordCount.toLocaleString()} words
                            </span>
                            <span className="flex items-center gap-1.5">
                                <Eye className="size-4" />
                                {article.views.toLocaleString()} views
                            </span>
                        </div>

                        {/* Share (top) */}
                        <div className="mt-4">
                            <ShareButtons title={article.title} url={preview.url} whatsappUrl={whatsappUrl} />
                            <button
                                onClick={toggleBookmark}
                                className={`mt-3 rounded-full px-3 py-1.5 text-xs font-semibold transition ${bookmarked ? 'bg-red-600 text-white' : 'border border-gray-300 text-gray-600 hover:border-red-400 hover:text-red-600 dark:border-gray-700 dark:text-gray-300'}`}
                            >
                                {bookmarked ? 'Bookmarked' : 'Save Article'}
                            </button>
                        </div>

                        {/* Content */}
                        <div
                            className="article-content mt-6"
                            dangerouslySetInnerHTML={{ __html: article.content }}
                        />



                        {/* Tags */}
                        {article.tags && article.tags.length > 0 && (
                            <div className="mt-8 flex flex-wrap items-center gap-2 border-t border-gray-200 pt-6 dark:border-gray-700">
                                <Tag className="size-4 text-gray-400" />
                                {article.tags.map((tag) => (
                                    <Link
                                        key={tag.id}
                                        href={`/tag/${tag.slug}`}
                                        className="rounded-full border border-gray-300 px-3 py-1 text-xs font-medium text-gray-600 transition hover:border-red-400 hover:text-red-600 dark:border-gray-700 dark:text-gray-400 dark:hover:border-red-500 dark:hover:text-red-400"
                                    >
                                        {tag.name}
                                    </Link>
                                ))}
                            </div>
                        )}

                        {/* Share (bottom) */}
                        <div className="mt-6 border-t border-gray-200 pt-6 dark:border-gray-700">
                            <ShareButtons title={article.title} url={preview.url} whatsappUrl={whatsappUrl} />
                        </div>

                        {/* Author Card */}
                        {article.author && (
                            <div className="mt-8 flex items-start gap-4 rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-gray-700 dark:bg-gray-800/50">
                                <div className="flex size-14 shrink-0 items-center justify-center rounded-full bg-red-100 text-xl font-bold text-red-600 dark:bg-red-900/30 dark:text-red-400">
                                    {article.author.name[0]}
                                </div>
                                <div>
                                    <p className="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">Written by</p>
                                    <p className="mt-0.5 font-bold text-gray-900 dark:text-white">{article.author.name}</p>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Author</p>
                                    {article.author_slug && (
                                        <Link href={`/author/${article.author_slug}`} className="mt-2 inline-block text-xs font-semibold text-red-600 hover:underline dark:text-red-400">
                                            View Author Page
                                        </Link>
                                    )}
                                </div>
                            </div>
                        )}

                        {/* Back link */}
                        <Link href="/" className="mt-8 inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 transition hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400">
                            <ArrowLeft className="size-4" />
                            Back to Home
                        </Link>

                        {/* Comments */}
                        <CommentSection
                            articleSlug={article.slug}
                            comments={comments}
                            commentsCount={commentsCount}
                        />
                    </article>

                    {/* ── Sidebar ──────────────────────────────────────────── */}
                    <aside className="space-y-8 lg:sticky lg:top-28 lg:self-start">

                        {/* Related articles */}
                        {related.length > 0 && (
                            <div>
                                <h3 className="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wide">
                                    <div className="h-4 w-1 rounded-full bg-red-600" />
                                    Related Articles
                                </h3>
                                <div className="space-y-5">
                                    {related.map((a) => (
                                        <RelatedCard key={a.id} article={a} />
                                    ))}
                                </div>
                            </div>
                        )}

                        {trending.length > 0 && (
                            <div>
                                <h3 className="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wide">
                                    <div className="h-4 w-1 rounded-full bg-red-600" />
                                    Trending Now
                                </h3>
                                <div className="space-y-2 rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
                                    {trending.map((item, index) => (
                                        <Link key={item.id} href={`/news/${item.slug}`} className="group flex gap-3 rounded-md p-2 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                            <span className="mt-0.5 text-xs font-black text-red-500">{index + 1}</span>
                                            <span className="line-clamp-2 text-sm font-medium group-hover:text-red-600 dark:group-hover:text-red-400">{item.title}</span>
                                        </Link>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* Categories nav */}
                        {navCategories.length > 0 && (
                            <div>
                                <h3 className="mb-3 flex items-center gap-2 text-sm font-bold uppercase tracking-wide">
                                    <div className="h-4 w-1 rounded-full bg-red-600" />
                                    Browse Categories
                                </h3>
                                <div className="flex flex-wrap gap-2">
                                    {navCategories.map((cat) => (
                                        <Link
                                            key={cat.id}
                                            href={`/category/${cat.slug}`}
                                            className="rounded-full px-3 py-1 text-sm font-medium text-white transition hover:opacity-80"
                                            style={{ backgroundColor: cat.color ?? '#6366f1' }}
                                        >
                                            {cat.name}
                                        </Link>
                                    ))}
                                </div>
                            </div>
                        )}

                    </aside>
                </div>
            </div>
        </PublicLayout>
    );
}
