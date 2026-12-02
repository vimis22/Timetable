import type { FeatureDefinition } from '@/shared/feature';
import { allocationFeature } from './allocation';
import { courseFeature } from './course';
import { pageFeature } from './page';
import { requestsFeature } from './requests';
import { schedulingFeature } from './scheduling';

/**
 * Feature registry: the frontend equivalent of ServiceLoader in the backend.
 * To add a feature, create its folder with a FeatureDefinition and add it here.
 * The routes and sidebar are built from this list (see app/routes.tsx).
 */
export const features: FeatureDefinition[] = [
  pageFeature,
  courseFeature,
  requestsFeature,
  allocationFeature,
  schedulingFeature,
];
