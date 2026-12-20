# Notificaciones Pro for Moodle

[Español](README.md) · [Installable ZIP](https://github.com/CarlosGallegos-21/moodle-local_notificacionespro/releases/download/v0.2.1-alpha/local_notificacionespro_2026121802.zip)

**0.2.1 alpha · Moodle 5.0.4 · GPL v3 or later**  
Carlos Antonio Gallegos García

This standalone local plugin helps learners find unfinished activities and gives teaching staff a course progress dashboard. The interface is primarily in Spanish.

![Student reminder and activity link](docs/desktop.png)

## Installation and first run

1. Back up your site and test on staging. Install the release ZIP through Site administration → Plugins → Install plugins, or clone into `local/notificacionespro` and complete the Moodle upgrade.
2. Enable completion tracking for the course and set completion rules for activities. Choose all eligible activities or select individual ones.
3. Open Notificaciones Pro under Local plugins. Keep simulation enabled while testing. Verify Moodle cron and outgoing mail before enabling scheduled messages.
4. Sign in as a test student. Only accessible activities with completion tracking and a view page count toward progress. Check the reminder again after finishing an activity.

## Day zero and scheduling

The default delay is zero days from the later of enrolment and course start. An upgrade changes a global one-day delay to zero while preserving course overrides. Scheduled reminders still follow the configured days and time.

## Mobile reminders

Learners can snooze the popup for 15 minutes, 1 hour, 3 hours or 24 hours across courses. Email schedules remain unchanged. Administrators can customize colors and upload a logo with PHP GD enabled.

![Mobile snooze controls](docs/mobile.png)

## Course dashboard

Review pending and overdue activities, export progress and simulate reminders. Keep student exports private. Use fictional data when reporting issues and never include API credentials. External delivery depends on the provider and site configuration.

![Course progress dashboard](docs/admin.png)

[License](LICENSE.txt)
