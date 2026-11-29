import { REQUIRED_TIME_COUNT } from '../constants';
import type { NewChangeRequest, Requirement } from '../types';

/** Same rules as course-requirements.php. Return an error message, or null when valid. */

export function validateRequirement(requirement: Requirement): string | null {
  if (!requirement.preferredBuilding) return 'Please select a valid preferred building.';
  if (requirement.preferredTimes.length !== REQUIRED_TIME_COUNT) return 'Please add exactly three preferred teaching times.';
  return null;
}

export function validateChangeRequest(request: NewChangeRequest): string | null {
  if (request.reason.trim().length < 5) return 'Please choose a request type and explain why you need the change.';
  if (request.type === 'Preferred time change' && request.requestedTimes.length !== REQUIRED_TIME_COUNT) {
    return 'Please select exactly three new preferred teaching times.';
  }
  return null;
}
