import { NavIcon } from '@/components/nav-icon';
import { SidebarGroup, SidebarGroupLabel, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { activeHrefFor } from '@/lib/utils';
import { type NavigationItem } from '@/types';
import { Link, usePage } from '@inertiajs/react';

export function NavMain({ items = [] }: { items: NavigationItem[] }) {
    const page = usePage();
    const activeHref = activeHrefFor(
        page.url,
        items.map((item) => item.href),
    );

    return (
        <SidebarGroup className="px-3 pt-2 pb-0">
            <SidebarGroupLabel>Menu</SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) => (
                    <SidebarMenuItem key={item.title}>
                        <SidebarMenuButton asChild isActive={activeHref === item.href} tooltip={item.title}>
                            <Link href={item.href} prefetch>
                                <NavIcon name={item.icon} />
                                <span className="group-data-[collapsible=icon]:hidden">{item.title}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    );
}
