<?php
/**
 * Capacity Helper Functions
 *
 * Handles course capacity calculations based on LearnPress _lp_max_students
 * and ew_registration counts.
 */

if (!defined('ABSPATH')) {
    exit;
}

class EW_Capacity
{

    /**
     * Get the maximum students allowed for a course.
     *
     * If the enrollment defines a quota for the course (_ew_course_quotas),
     * it takes precedence; otherwise falls back to LearnPress _lp_max_students.
     *
     * @param int $course_id     Course ID.
     * @param int $enrollment_id Optional. Enrollment ID for per-enrollment quota.
     * @return int Maximum students (0 = unlimited).
     */
    public static function get_max_students($course_id, $enrollment_id = 0)
    {
        if ($enrollment_id) {
            $quotas = get_post_meta($enrollment_id, '_ew_course_quotas', true);
            if (is_array($quotas) && !empty($quotas[$course_id])) {
                return absint($quotas[$course_id]);
            }
        }

        $max_students = get_post_meta($course_id, '_lp_max_students', true);
        return absint($max_students);
    }

    /**
     * Get the number of registered students for a course in an enrollment.
     * Uses transient cache to avoid repeated queries on every page load.
     *
     * @param int $enrollment_id Enrollment ID.
     * @param int $course_id     Course ID.
     * @return int Number of registered students.
     */
    public static function get_registered_count($enrollment_id, $course_id)
    {
        $cache_key = 'ew_reg_count_' . $enrollment_id . '_' . $course_id;
        $count = get_transient($cache_key);

        if (false !== $count) {
            return (int) $count;
        }

        $registered = get_posts(array(
            'post_type'      => 'ew_registration',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'post_status'    => 'publish',
            'meta_query'     => array(
                'relation' => 'AND',
                array(
                    'key'   => '_ew_enrollment_id',
                    'value' => $enrollment_id,
                    'type'  => 'NUMERIC',
                ),
                array(
                    'key'   => '_ew_course_id',
                    'value' => $course_id,
                    'type'  => 'NUMERIC',
                ),
            ),
        ));

        $count = count($registered);
        set_transient($cache_key, $count, 5 * MINUTE_IN_SECONDS);

        return $count;
    }

    /**
     * Invalidate the registered count cache for a given enrollment/course pair.
     *
     * @param int $enrollment_id Enrollment ID.
     * @param int $course_id     Course ID.
     */
    public static function invalidate_count_cache($enrollment_id, $course_id)
    {
        delete_transient('ew_reg_count_' . $enrollment_id . '_' . $course_id);
    }

    /**
     * Get available spots for a course in an enrollment
     *
     * @param int $enrollment_id Enrollment ID.
     * @param int $course_id     Course ID.
     * @return int|null Available spots (null = unlimited).
     */
    public static function get_available_spots($enrollment_id, $course_id)
    {
        $max_students = self::get_max_students($course_id, $enrollment_id);

        // If max_students is 0, spots are unlimited
        if ($max_students === 0) {
            return null;
        }

        $registered = self::get_registered_count($enrollment_id, $course_id);
        $available = $max_students - $registered;

        return max(0, $available);
    }

    /**
     * Check if there are available spots
     *
     * @param int $enrollment_id Enrollment ID.
     * @param int $course_id     Course ID.
     * @return bool True if spots are available.
     */
    public static function has_available_spots($enrollment_id, $course_id)
    {
        $available = self::get_available_spots($enrollment_id, $course_id);

        // null means unlimited
        if ($available === null) {
            return true;
        }

        return $available > 0;
    }

    /**
     * Get capacity info array.
     * Computes all values with a single call to get_registered_count.
     *
     * @param int $enrollment_id Enrollment ID.
     * @param int $course_id     Course ID.
     * @return array Capacity information.
     */
    public static function get_capacity_info($enrollment_id, $course_id)
    {
        $max_students = self::get_max_students($course_id, $enrollment_id);
        $registered   = self::get_registered_count($enrollment_id, $course_id);
        $is_unlimited = $max_students === 0;
        $available    = $is_unlimited ? null : max(0, $max_students - $registered);
        $has_spots    = $is_unlimited || $available > 0;

        return array(
            'max_students'   => $max_students,
            'registered'     => $registered,
            'available'      => $available,
            'is_unlimited'   => $is_unlimited,
            'has_spots'      => $has_spots,
        );
    }
}
