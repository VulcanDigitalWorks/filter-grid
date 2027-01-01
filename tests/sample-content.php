<?php
/**
 * Made-up treatments for a made-up clinic. Used by the tests and the demo.
 *
 * @package FilterGrid
 */

register_taxonomy( 'body-part', 'treatment', array( 'public' => true, 'labels' => array( 'name' => 'Body parts', 'singular_name' => 'Body part' ) ) );
register_taxonomy( 'care-type', 'treatment', array( 'public' => true, 'labels' => array( 'name' => 'Types of care', 'singular_name' => 'Type of care' ) ) );
register_taxonomy( 'office', 'treatment', array( 'public' => true, 'labels' => array( 'name' => 'Offices', 'singular_name' => 'Office' ) ) );
register_taxonomy( 'billing-code', 'treatment', array( 'public' => false ) );
register_post_type( 'treatment', array( 'public' => true, 'supports' => array( 'title', 'excerpt', 'editor' ), 'labels' => array( 'name' => 'Treatments', 'singular_name' => 'Treatment', 'search_items' => 'Search treatments' ) ) );

foreach ( array(
	array( 'ACL repair', 'Rebuilds a torn knee ligament through small openings.', 'Knee', 'Surgery', 'Riverside' ),
	array( 'Back pain visit', 'An exam and a plan for pain that has lasted more than a few weeks.', 'Back', 'Office visit', 'Riverside, Hilltop' ),
	array( 'Balance training', 'Guided practice that lowers the chance of a fall.', 'Hip, Knee, Foot and ankle', 'Physical therapy', 'Hilltop' ),
	array( 'Carpal tunnel release', 'Takes pressure off the nerve that causes numb fingers.', 'Hand and wrist', 'Surgery', 'Hilltop' ),
	array( 'Custom orthotics', 'Shoe inserts shaped to your feet.', 'Foot and ankle', 'Office visit', 'Riverside' ),
	array( 'Fracture care', 'X-rays, casting and follow-up for broken bones.', 'Hand and wrist, Foot and ankle', 'Office visit', 'Riverside, Hilltop' ),
	array( 'Hip replacement', 'Replaces a worn joint, with a recovery plan set before surgery.', 'Hip', 'Surgery', 'Riverside' ),
	array( 'Joint injection', 'Medicine placed in the joint to calm swelling.', 'Knee, Shoulder, Hip', 'Office visit', 'Riverside, Hilltop' ),
	array( 'Knee replacement', 'Replaces the worn surfaces of the knee.', 'Knee', 'Surgery', 'Riverside' ),
	array( 'Rotator cuff repair', 'Reattaches a torn shoulder tendon.', 'Shoulder', 'Surgery', 'Hilltop' ),
	array( 'Shoulder therapy', 'Exercises that bring back reach and strength.', 'Shoulder', 'Physical therapy', 'Riverside, Hilltop' ),
	array( 'Spine therapy', 'Hands-on care and core work for the back and neck.', 'Back', 'Physical therapy', 'Hilltop' ),
) as list( $title, $excerpt, $parts, $care, $offices ) ) {
	$id = wp_insert_post( array( 'post_type' => 'treatment', 'post_status' => 'publish', 'post_title' => $title, 'post_excerpt' => $excerpt ) );
	wp_set_object_terms( $id, explode( ', ', $parts ), 'body-part' );
	wp_set_object_terms( $id, $care, 'care-type' );
	wp_set_object_terms( $id, explode( ', ', $offices ), 'office' );
	wp_set_object_terms( $id, 'private-code', 'billing-code' );
}
