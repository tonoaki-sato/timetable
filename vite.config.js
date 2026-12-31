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
                'resources/js/pdf-reports.js',
                'resources/js/schedules.js',
                'resources/js/sections.js',
                'resources/js/assignments.js',
                'resources/js/tasks.js',
                'resources/js/presentation.js',
                'resources/js/manual.js',
                'resources/js/locations.js',
                'resources/js/equipments.js',
                'resources/js/equipment-requirements.js',
                'resources/js/equipment-rentals.js',
                'resources/js/equipment-rental-breakdown.js',
                'resources/js/staff.js',
                'resources/js/staff-myshift.js',
                'resources/js/organizations.js',
                'resources/js/vendors.js',
                'resources/js/booth-facility-masters.js',
                'resources/js/areas.js',
                'resources/js/site-maps-index.js',
                'resources/js/site-map-editor.js',
                'resources/js/site-base-maps.js',
                'resources/js/timetables.js',
                'resources/js/users.js',
                'resources/js/festival-editions.js',
                'resources/js/goza-pricing.js',
                'resources/js/goza-applications.js',
                'resources/js/goza-roster.js',
                'resources/js/goza-checkin.js',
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
    build: {
        rolldownOptions: {
            output: {
                codeSplitting: {
                    groups: [
                        {
                            name: 'app-utils',
                            test: /\/resources\/js\/utils\//,
                        },
                    ],
                },
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
