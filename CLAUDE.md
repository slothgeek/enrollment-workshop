# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

Enrollment Workshop is a WordPress plugin that manages student enrollment for LearnPress courses. Administrators define enrollment periods with authorized student lists and available courses. Parents/guardians can enroll students via a frontend form.

**Dependency:** Requires LearnPress plugin to be active.

## Architecture

### Entry Point & Initialization
- `enrollment-workshop.php` - Main plugin file, checks LearnPress dependency, loads on `plugins_loaded`
- `includes/class-ew-loader.php` - Central loader that initializes all components

### Custom Post Types
- `ew_enrollment` - Enrollment periods with date ranges, student lists, and course assignments
- `ew_registration` - Individual student registrations (created via frontend form)

### Key Components
| Directory | Purpose |
|-----------|---------|
| `includes/post-types/` | CPT registration classes |
| `includes/meta-boxes/` | Admin interfaces for CPTs |
| `includes/shortcodes/` | `[ew_enrollment_button]` shortcode |
| `includes/ajax/` | Form submission and student search handlers |
| `includes/admin/` | CSV export functionality |
| `templates/shortcode/` | Frontend button and modal template |
| `assets/js/` | Admin (CSV import, repeater) and frontend (modal, AJAX search) |
| `assets/css/` | Admin and frontend styles |

### Data Flow
1. Admin creates `ew_enrollment` with: dates, student list (name, cedula, autorizado), LearnPress course IDs
2. Shortcode `[ew_enrollment_button enrollment_id="X"]` placed on `lp_course` pages
3. Frontend validates: date range, course membership, student availability
4. AJAX search filters students (excludes already registered, one per enrollment)
5. Form validates: guardian cedula must match student's `autorizado` field
6. Creates `ew_registration` post with all enrollment data

### AJAX Actions
- `ew_submit_enrollment` - Process enrollment form
- `ew_search_students` - Autocomplete student search (filters out registered students)

### Meta Fields
**ew_enrollment:**
- `_ew_start_date`, `_ew_end_date` - Enrollment period
- `_ew_students` - Array: `[{name, cedula, autorizado}]`
- `_ew_courses` - Array of LearnPress course IDs
- `_ew_course_quotas` - Array: `[course_id => quota]`. Per-enrollment course capacity; falls back to LearnPress `_lp_max_students` when not set

**ew_registration:**
- `_ew_enrollment_id`, `_ew_course_id` - References
- `_ew_student_name`, `_ew_student_cedula` - Student info
- `_ew_guardian_name`, `_ew_guardian_cedula`, `_ew_guardian_email` - Guardian info
- `_ew_registration_date` - Timestamp

## Conventions

- Class naming: `EW_` prefix, e.g., `EW_Enrollment_CPT`
- Hook prefix: `ew_`
- Nonce: `ew_enrollment_nonce`
- Text domain: `enrollment-workshop`
- All user-facing strings in Spanish
