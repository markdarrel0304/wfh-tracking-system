

import Alpine from 'alpinejs';
import { createWorkspaceDatePicker, createProfileWeekCalendar } from './workspace-calendar';
import { createWfhRequestGuide } from './wfh-request-guide';
import { createAccomplishmentComposer } from './accomplishment-composer';
import { createProfileEditor } from './profile-editor';
import { createEmployeeDashboard } from './employee-dashboard';

window.Alpine = Alpine;

Alpine.data('wfhRequestGuide', createWfhRequestGuide);
Alpine.data('accomplishmentComposer', createAccomplishmentComposer);
Alpine.data('profileEditor', createProfileEditor);
Alpine.data('employeeDashboard', createEmployeeDashboard);

Alpine.data('workspaceDatePicker', createWorkspaceDatePicker);
Alpine.data('profileWeekCalendar', createProfileWeekCalendar);

Alpine.start();
