import { Head, Link, router, usePage } from '@inertiajs/react';
import clsx from 'clsx';
import { LogOut, Menu, MoreHorizontal, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Avatar } from '@/Components/ui';
import { semesterName } from '@/lib/format';
import { Wordmark } from './Brand';
import Flash from './Flash';
import { portals, visibleNav } from './nav';

function isActive(url, item) {
    const path = url.split('?')[0];
    if (item.match) return path.startsWith(item.match);
    if (item.exact) return path === item.href;
    return path === item.href || path.startsWith(item.href + '/');
}

/** Up to four shortcuts for the phone tab bar: the portal's preferred ones that this person can see. */
function bottomTabs(portal, items) {
    const links = items.filter((i) => !i.heading);
    const preferred = (portal.tabs || []).map((href) => links.find((i) => i.href === href)).filter(Boolean);
    const picked = [...preferred, ...links.filter((i) => !preferred.includes(i))].slice(0, links.length > 4 ? 4 : links.length);
    return { tabs: picked, hasMore: links.length > picked.length };
}

function SidebarNav({ portal, items, url, onNavigate }) {
    return (
        <div className="flex h-full flex-col overflow-hidden rounded-2xl bg-forest-900 text-forest-50 shadow-[0_10px_30px_-12px_rgb(5_38_21/0.55)]">
            <div className="flex h-16 shrink-0 items-center justify-between px-5">
                <Wordmark portal={portal.name} href={items.find((i) => !i.heading)?.href ?? '/'} />
                {onNavigate && (
                    <button className="rounded-lg p-1.5 text-white/80 hover:bg-white/10" onClick={onNavigate} aria-label="Close menu">
                        <X className="size-5" />
                    </button>
                )}
            </div>
            <div className="mx-4 h-px bg-white/10" />
            <nav className="flex-1 space-y-0.5 overflow-y-auto px-3 py-3 [scrollbar-width:thin]" aria-label="Main">
                {items.map((item, i) =>
                    item.heading ? (
                        <p key={i} className="px-3 pt-5 pb-1.5 text-xs font-medium text-forest-200/70">{item.heading}</p>
                    ) : (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={clsx(
                                'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors',
                                isActive(url, item) ? 'bg-white text-forest-900 shadow-sm' : 'text-forest-100/80 hover:bg-white/10 hover:text-white',
                            )}
                            aria-current={isActive(url, item) ? 'page' : undefined}
                        >
                            <item.icon className={clsx('size-[18px] shrink-0', isActive(url, item) ? 'text-forest-700' : 'opacity-80')} aria-hidden />
                            <span className="truncate">{item.label}</span>
                            {isActive(url, item) && <span className="ml-auto size-1.5 rounded-full bg-gold-400" aria-hidden />}
                        </Link>
                    ),
                )}
            </nav>
            {portal.switchTo && (
                <div className="shrink-0 p-3">
                    <Link href={portal.switchTo.href} className="flex items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5 text-sm font-medium text-gold-300 hover:bg-white/10">
                        <portal.switchTo.icon className="size-[18px]" aria-hidden />
                        {portal.switchTo.label}
                    </Link>
                </div>
            )}
        </div>
    );
}

/**
 * Floating layout: the sidebar and the top bar are separate rounded cards with space around them.
 * Desktop: sidebar fixed down the left, full height. Phone: top bar, slide-in sidebar and a bottom tab bar,
 * the same pattern the future mobile apps will use.
 */
export default function PortalLayout({ title, children, wide = false }) {
    const { portal: key, auth, currentSession } = usePage().props;
    const { url } = usePage();
    const portal = portals[key] ?? portals.staff;
    const roles = auth.user?.roles ?? [];
    const items = visibleNav(portal.nav(roles, auth.user?.duties ?? {}, auth.user?.permissions ?? [], auth.user?.sections ?? {}));
    const { tabs, hasMore } = bottomTabs(portal, items);
    const [open, setOpen] = useState(false);

    useEffect(() => router.on('navigate', () => setOpen(false)), []);
    useEffect(() => {
        document.body.style.overflow = open ? 'hidden' : '';
        const onKey = (e) => e.key === 'Escape' && setOpen(false);
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [open]);

    return (
        <>
            <Head title={title} />
            <div className="min-h-screen bg-paper">
                {/* Desktop sidebar: its own card, inset from the edges, full height */}
                <aside className="no-print fixed inset-y-4 left-4 z-30 hidden w-[264px] lg:block">
                    <SidebarNav portal={portal} items={items} url={url} />
                </aside>

                {/* Phone and tablet: the same card slides in from the left */}
                <div className={clsx('no-print fixed inset-0 z-50 lg:hidden', open ? 'pointer-events-auto' : 'pointer-events-none')} aria-hidden={!open}>
                    <div className={clsx('absolute inset-0 bg-forest-950/50 backdrop-blur-[2px] transition-opacity duration-200', open ? 'opacity-100' : 'opacity-0')} onClick={() => setOpen(false)} />
                    <aside
                        className={clsx(
                            'absolute top-3 bottom-3 left-3 w-[min(19rem,calc(100vw-1.5rem))] transition-transform duration-200 ease-out',
                            open ? 'translate-x-0' : '-translate-x-[calc(100%+1rem)]',
                        )}
                        style={{ top: 'max(0.75rem, env(safe-area-inset-top))', bottom: 'max(0.75rem, env(safe-area-inset-bottom))' }}
                    >
                        <SidebarNav portal={portal} items={items} url={url} onNavigate={() => setOpen(false)} />
                    </aside>
                </div>

                <div className="px-3 pt-3 pb-28 sm:px-4 lg:pt-4 lg:pr-4 lg:pb-6 lg:pl-[296px]" style={{ paddingTop: 'max(0.75rem, env(safe-area-inset-top))' }}>
                    {/* Top bar: a separate card, not joined to the sidebar */}
                    <header className="no-print sticky top-3 z-20 flex h-16 items-center gap-3 rounded-2xl border border-line/70 bg-white/90 px-3 shadow-[0_6px_24px_-14px_rgb(5_38_21/0.35)] backdrop-blur sm:px-5 lg:top-4">
                        <button className="rounded-xl p-2 text-forest-900 hover:bg-paper lg:hidden" onClick={() => setOpen(true)} aria-label="Open menu">
                            <Menu className="size-5" />
                        </button>
                        <div className="min-w-0 lg:hidden">
                            <p className="truncate font-serif text-base font-semibold text-forest-950">{title}</p>
                        </div>
                        {currentSession && (
                            <p className="hidden truncate text-sm text-muted lg:block">
                                <span className="font-semibold text-forest-900">{currentSession.name}</span> session, {semesterName(currentSession.current_semester).toLowerCase()}
                            </p>
                        )}
                        <div className="ml-auto flex shrink-0 items-center gap-2 sm:gap-3">
                            {auth.user && (
                                <>
                                    <div className="hidden text-right leading-tight md:block">
                                        <p className="text-sm font-semibold text-ink">{auth.user.full_name}</p>
                                        <p className="text-xs text-muted">{auth.user.identifier}</p>
                                    </div>
                                    <Avatar initials={auth.user.initials} size="sm" />
                                    <Link
                                        href={portal.logout}
                                        method="post"
                                        as="button"
                                        className="inline-flex items-center gap-1.5 rounded-xl px-2 py-2 text-sm font-medium text-muted hover:bg-paper hover:text-torch-600"
                                        aria-label="Sign out"
                                    >
                                        <LogOut className="size-4" aria-hidden />
                                        <span className="hidden sm:inline">Sign out</span>
                                    </Link>
                                </>
                            )}
                        </div>
                    </header>

                    <main className={clsx('mx-auto pt-5 lg:pt-7', wide ? 'max-w-[90rem]' : 'max-w-6xl')}>
                        {currentSession && (
                            <p className="mb-3 text-xs text-muted lg:hidden">
                                <span className="font-semibold text-forest-900">{currentSession.name}</span> session, {semesterName(currentSession.current_semester).toLowerCase()}
                            </p>
                        )}
                        <Flash />
                        {children}
                    </main>
                </div>

                {/* Phone tab bar, floating above the bottom edge */}
                <nav
                    className="no-print fixed inset-x-3 z-30 flex items-stretch justify-around rounded-2xl border border-line/70 bg-white/95 p-1.5 shadow-[0_10px_30px_-12px_rgb(5_38_21/0.45)] backdrop-blur lg:hidden"
                    style={{ bottom: 'max(0.75rem, env(safe-area-inset-bottom))' }}
                    aria-label="Quick links"
                >
                    {tabs.map((t) => {
                        const active = isActive(url, t);
                        return (
                            <Link key={t.href} href={t.href} className={clsx('flex min-w-0 flex-1 flex-col items-center gap-0.5 rounded-xl px-1 py-1.5 text-[11px] font-medium', active ? 'bg-forest-800 text-white' : 'text-muted hover:text-forest-800')} aria-current={active ? 'page' : undefined}>
                                <t.icon className="size-5" aria-hidden />
                                <span className="max-w-full truncate">{t.short || t.label}</span>
                            </Link>
                        );
                    })}
                    {hasMore && (
                        <button onClick={() => setOpen(true)} className="flex min-w-0 flex-1 flex-col items-center gap-0.5 rounded-xl px-1 py-1.5 text-[11px] font-medium text-muted hover:text-forest-800">
                            <MoreHorizontal className="size-5" aria-hidden />
                            <span>More</span>
                        </button>
                    )}
                </nav>
            </div>
        </>
    );
}
