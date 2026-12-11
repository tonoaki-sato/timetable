import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/dashboard.js',
                'resources/js/timetable-matrix.js',
                'resources/js/calendar.js',
                'resources/js/schedules.js',
                'resources/js/lanes.js',
                'resources/js/timetable-lanes.js',
                'resources/js/timetable-assignments.js',
                'resources/js/timetable-task-modal.js',
                'resources/js/presentation.js',
                'resources/js/locations.js',
                'resources/js/equipments.js',
                'resources/js/equipment-requirements.js',
                'resources/js/logistics.js',
                'resources/js/logistics-timeline.js',
                'resources/js/logistics-lookup.js',
                'resources/js/logistics-rentals.js',
                'resources/js/staff.js',
                'resources/js/staff-myshift.js',
                'resources/js/organizations.js',
                'resources/js/vendors.js',
                'resources/js/booths.js',
                'resources/js/layout-areas.js',
                'resources/js/site-layout-editor.js',
                'resources/js/cone-map-editor.js',
                'resources/js/site-base-maps.js',
                'resources/js/timetables.js',
                'resources/js/users.js',
                'resources/js/festival-editions.js',
                'resources/js/goza-pricing.js',
                'resources/js/goza-applications.js',
                'resources/js/goza-csv-import.js',
                'resources/js/goza-extinguishers.js',
                'resources/js/goza-checkin.js',
                'resources/js/goza-setup-patrol.js',
                'resources/js/goza-incidents.js',
                'resources/js/visitor-maps.js',
                'resources/js/visitor-map-editor.js',
                'resources/js/visitor-map-preview.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
