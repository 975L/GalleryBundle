/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

import { startStimulusApp } from '@symfony/stimulus-bundle';
import GalleryMediaSelectionController from './js/gallery-media-selection.js';
import GalleryMediaSortController from './js/gallery-media-sort.js';
import GalleryUploadLimitsController from './js/gallery-upload-limits.js';

// EasyAdmin-only controllers in their own module script, all c975L barrels sharing one Stimulus application
globalThis.c975lStimulusApp ??= startStimulusApp();
const app = globalThis.c975lStimulusApp;

// Kebab-case on purpose: the identifier is what Stimulus derives data-gallery-upload-limits-* from, and a camelCase one would look for data-galleryUploadLimits-* instead
app.register('gallery-media-selection', GalleryMediaSelectionController);
app.register('gallery-media-sort', GalleryMediaSortController);
app.register('gallery-upload-limits', GalleryUploadLimitsController);
