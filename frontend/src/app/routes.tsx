import type { NavItem } from '@/shared/components';
import type { Area, FeatureRoute } from '@/shared/feature';
import { features } from '@/features';

/** All routes that features contribute to an area. */
export function routesFor(area: Area): FeatureRoute[] {
  return features.flatMap((feature) => feature.routes[area] ?? []);
}

/** Sidebar entries for an area, sorted by each route's nav.order. */
export function navItemsFor(area: Area): NavItem[] {
  return routesFor(area)
    .filter((route) => route.nav)
    .sort((a, b) => a.nav!.order - b.nav!.order)
    .map((route) => ({
      to: route.path ? `/${area}/${route.path}` : `/${area}`,
      label: route.nav!.label,
      icon: route.nav!.icon,
      end: route.path === '',
    }));
}
