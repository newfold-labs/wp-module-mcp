<?php

namespace BLU;

/**
 * Tests for BLU global functions.
 *
 * @coversNothing
 */
class FunctionsWPUnitTest extends \lucatume\WPBrowser\TestCase\WPTestCase {

	/**
	 * Verifies blu_get_status_type returns success for 2xx and 3xx.
	 *
	 * @return void
	 */
	public function test_blu_get_status_type_success() {
		$this->assertSame( 'success', blu_get_status_type( 200 ) );
		$this->assertSame( 'success', blu_get_status_type( 201 ) );
		$this->assertSame( 'success', blu_get_status_type( 301 ) );
	}

	/**
	 * Verifies blu_get_status_type returns error for 4xx and 5xx.
	 *
	 * @return void
	 */
	public function test_blu_get_status_type_error() {
		$this->assertSame( 'error', blu_get_status_type( 400 ) );
		$this->assertSame( 'error', blu_get_status_type( 404 ) );
		$this->assertSame( 'error', blu_get_status_type( 500 ) );
	}

	/**
	 * Verifies blu_get_status_type returns unknown for other codes.
	 *
	 * @return void
	 */
	public function test_blu_get_status_type_unknown() {
		$this->assertSame( 'unknown', blu_get_status_type( 0 ) );
		$this->assertSame( 'unknown', blu_get_status_type( 100 ) );
	}

	/**
	 * Verifies blu_prepare_ability_response returns array with statusCode, status, message.
	 *
	 * @return void
	 */
	public function test_blu_prepare_ability_response() {
		$result = blu_prepare_ability_response( 200, array( 'key' => 'value' ) );
		$this->assertIsArray( $result );
		$this->assertArrayHasKey( 'statusCode', $result );
		$this->assertArrayHasKey( 'status', $result );
		$this->assertArrayHasKey( 'message', $result );
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'success', $result['status'] );
		$this->assertSame( array( 'key' => 'value' ), $result['message'] );
	}

	/**
	 * Verifies blu_standardize_rest_response with WP_Error returns error format.
	 *
	 * @return void
	 */
	public function test_blu_standardize_rest_response_wp_error() {
		$error  = new \WP_Error( 'code', 'Error message' );
		$result = blu_standardize_rest_response( $error );
		$this->assertSame( $error, $result );
	}

	/**
	 * Verifies blu_standardize_rest_response with WP_REST_Response returns response format.
	 *
	 * @return void
	 */
	public function test_blu_standardize_rest_response_rest_response() {
		$response = new \WP_REST_Response( array( 'data' => 'value' ), 201 );
		$result   = blu_standardize_rest_response( $response );
		$this->assertIsArray( $result );
		$this->assertSame( 201, $result['statusCode'] );
		$this->assertSame( 'success', $result['status'] );
		$this->assertSame( array( 'data' => 'value' ), $result['message'] );
	}

	/**
	 * Verifies blu_standardize_rest_response with unexpected type returns 500.
	 *
	 * @return void
	 */
	public function test_blu_standardize_rest_response_unexpected() {
		$result = blu_standardize_rest_response( 'not valid' );
		$this->assertWPError( $result );
		$this->assertSame( 500, $result->get_error_data()['status'] );
	}

	/**
	 * Verifies blu_get_abilities_by_category with no abilities returns empty array.
	 *
	 * @return void
	 */
	public function test_blu_get_abilities_by_category_empty() {
		$abilities = blu_get_abilities_by_category( 'blu-mcp' );
		$this->assertIsArray( $abilities );
	}

	/**
	 * Verifies blu_filter_abilities_by_category with empty array returns empty.
	 *
	 * @return void
	 */
	public function test_blu_filter_abilities_by_category_empty() {
		$filtered = blu_filter_abilities_by_category( array(), 'blu-mcp' );
		$this->assertSame( array(), $filtered );
	}

	/**
	 * Verifies blu_filter_abilities_by_namespace with empty array returns empty.
	 *
	 * @return void
	 */
	public function test_blu_filter_abilities_by_namespace_empty() {
		$filtered = blu_filter_abilities_by_namespace( array(), 'blu' );
		$this->assertSame( array(), $filtered );
	}

	/**
	 * Verifies blu_get_ability_categories returns array.
	 *
	 * @return void
	 */
	public function test_blu_get_ability_categories_returns_array() {
		$categories = blu_get_ability_categories();
		$this->assertIsArray( $categories );
	}

	/**
	 * Verifies blu_register_ability returns null when wp_register_ability is unavailable.
	 *
	 * @return void
	 */
	public function test_blu_register_ability_returns_null_when_wp_unavailable() {
		if ( function_exists( 'wp_register_ability' ) ) {
			$this->markTestSkipped( 'WP Abilities API is available; fallback not exercised.' );
		}
		$this->assertNull( blu_register_ability( 'test-ability', array( 'label' => 'Test' ) ) );
	}

	/**
	 * Verifies blu_unregister_ability returns null when wp_unregister_ability is unavailable.
	 *
	 * @return void
	 */
	public function test_blu_unregister_ability_returns_null_when_wp_unavailable() {
		if ( function_exists( 'wp_unregister_ability' ) ) {
			$this->markTestSkipped( 'WP Abilities API is available; fallback not exercised.' );
		}
		$this->assertNull( blu_unregister_ability( 'test-ability' ) );
	}

	/**
	 * Verifies blu_get_ability returns null when wp_get_ability is unavailable.
	 *
	 * @return void
	 */
	public function test_blu_get_ability_returns_null_when_wp_unavailable() {
		if ( function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'WP Abilities API is available; fallback not exercised.' );
		}
		$this->assertNull( blu_get_ability( 'test-ability' ) );
	}

	/**
	 * Verifies blu_register_ability_category returns null when wp_register_ability_category is unavailable.
	 *
	 * @return void
	 */
	public function test_blu_register_ability_category_returns_null_when_wp_unavailable() {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			$this->markTestSkipped( 'WP Ability Categories API is available; fallback not exercised.' );
		}
		$this->assertNull( blu_register_ability_category( 'test-cat', array( 'label' => 'Test' ) ) );
	}

	/**
	 * Verifies blu_unregister_ability_category returns null when wp_unregister_ability_category is unavailable.
	 *
	 * @return void
	 */
	public function test_blu_unregister_ability_category_returns_null_when_wp_unavailable() {
		if ( function_exists( 'wp_unregister_ability_category' ) ) {
			$this->markTestSkipped( 'WP Ability Categories API is available; fallback not exercised.' );
		}
		$this->assertNull( blu_unregister_ability_category( 'test-cat' ) );
	}

	/**
	 * Verifies blu_get_ability_category returns null when wp_get_ability_category is unavailable.
	 *
	 * @return void
	 */
	public function test_blu_get_ability_category_returns_null_when_wp_unavailable() {
		if ( function_exists( 'wp_get_ability_category' ) ) {
			$this->markTestSkipped( 'WP Ability Categories API is available; fallback not exercised.' );
		}
		$this->assertNull( blu_get_ability_category( 'test-cat' ) );
	}

	/**
	 * Verifies blu_standardize_rest_response with WP_Error and empty code uses 500.
	 *
	 * @return void
	 */
	public function test_blu_standardize_rest_response_wp_error_empty_code_uses_500() {
		$error  = new \WP_Error( '', 'Error with no code' );
		$result = blu_standardize_rest_response( $error );
		$this->assertSame( $error, $result );
	}

	/**
	 * Verifies legacy error envelopes coerce to WP_Error for MCP isError.
	 *
	 * @return void
	 */
	public function test_blu_coerce_ability_error_to_wp_error() {
		$envelope = array(
			'statusCode' => 400,
			'status'     => 'error',
			'message'    => 'Unsupported file type.',
		);
		$result   = blu_coerce_ability_error_to_wp_error( $envelope );
		$this->assertWPError( $result );
		$this->assertSame( 'Unsupported file type.', $result->get_error_message() );
		$this->assertSame( array( 'status' => 400 ), $result->get_error_data() );
		$no_status_flag = blu_coerce_ability_error_to_wp_error(
			array(
				'statusCode' => 400,
				'message'    => 'Legacy without status key.',
			)
		);
		$this->assertWPError( $no_status_flag );
		$string_status = blu_coerce_ability_error_to_wp_error(
			array(
				'statusCode' => '403',
				'status'     => 'error',
				'message'    => 'Forbidden',
			)
		);
		$this->assertWPError( $string_status );
		$this->assertSame( 403, $string_status->get_error_data()['status'] );
		$success = array(
			'statusCode' => 200,
			'status'     => 'success',
		);
		$this->assertSame( $success, blu_coerce_ability_error_to_wp_error( $success ) );

		$rest_error = blu_coerce_ability_error_to_wp_error(
			array(
				'statusCode' => 404,
				'status'     => 'error',
				'message'    => array(
					'code'    => 'not_found',
					'message' => 'Missing item',
				),
			)
		);
		$this->assertWPError( $rest_error );
		$this->assertSame( 'not_found', $rest_error->get_error_code() );
		$this->assertSame( 'Missing item', $rest_error->get_error_message() );

		$status_only = blu_coerce_ability_error_to_wp_error(
			array(
				'status'  => 'error',
				'message' => 'Broken without statusCode',
			)
		);
		$this->assertSame(
			array(
				'status'  => 'error',
				'message' => 'Broken without statusCode',
			),
			$status_only
		);

		$success_diagnostic = blu_coerce_ability_error_to_wp_error(
			array(
				'statusCode' => 200,
				'status'     => 'success',
				'message'    => array(
					'healthy' => true,
					'note'    => 'upstream returned status error in body only',
				),
			)
		);
		$this->assertIsArray( $success_diagnostic );
		$this->assertSame( 'success', $success_diagnostic['status'] );

		$ambiguous_error_word = blu_coerce_ability_error_to_wp_error(
			array(
				'statusCode' => 200,
				'status'     => 'error',
				'message'    => 'Diagnostic label only',
			)
		);
		$this->assertIsArray( $ambiguous_error_word );
		$this->assertSame( 200, $ambiguous_error_word['statusCode'] );

		$not_envelope = blu_coerce_ability_error_to_wp_error(
			array(
				'statusCode' => 404,
				'found'      => false,
			)
		);
		$this->assertIsArray( $not_envelope );

		$explicit_unknown = blu_coerce_ability_error_to_wp_error(
			array(
				'statusCode' => 404,
				'status'     => 'unknown',
				'message'    => 'Non-standard status label',
			)
		);
		$this->assertIsArray( $explicit_unknown );
		$this->assertSame( 'unknown', $explicit_unknown['status'] );
	}

	/**
	 * Verifies blu_prepare_ability_response with error status code sets status to error.
	 *
	 * @return void
	 */
	public function test_blu_prepare_ability_response_error_status() {
		$result = blu_prepare_ability_response(
			404,
			array(
				'code'    => 'not_found',
				'message' => 'Not found',
				'data'    => array(
					'status' => 404,
					'detail' => 'example',
				),
			)
		);
		$this->assertWPError( $result );
		$this->assertSame( 'not_found', $result->get_error_code() );
		$this->assertSame( 'Not found', $result->get_error_message() );
		$this->assertSame(
			array(
				'status' => 404,
				'detail' => 'example',
			),
			$result->get_error_data()
		);
	}

	/**
	 * Verifies blu_filter_abilities_by_category keeps abilities matching the category.
	 *
	 * @return void
	 */
	public function test_blu_filter_abilities_by_category_filters_by_category() {
		// phpcs:disable Generic.Commenting.DocComment.MissingShort,Squiz.Commenting.FunctionComment.Missing -- stub for test
		$match    = new class() {
			public function get_category() {
				return 'blu-mcp';
			}
			public function get_name() {
				return 'blu/test';
			}
		};
		$no_match = new class() {
			public function get_category() {
				return 'other';
			}
			public function get_name() {
				return 'other/test';
			}
		};
		// phpcs:enable
		$filtered = blu_filter_abilities_by_category( array( $match, $no_match ), 'blu-mcp' );
		$this->assertCount( 1, $filtered );
		$this->assertSame( $match, $filtered[0] );
	}

	/**
	 * Verifies blu_filter_abilities_by_namespace keeps abilities matching the namespace.
	 *
	 * @return void
	 */
	public function test_blu_filter_abilities_by_namespace_filters_by_namespace() {
		// phpcs:disable Generic.Commenting.DocComment.MissingShort,Squiz.Commenting.FunctionComment.Missing -- stub for test
		$match    = new class() {
			public function get_category() {
				return 'blu-mcp';
			}
			public function get_name() {
				return 'blu/site-info';
			}
		};
		$no_match = new class() {
			public function get_category() {
				return 'blu-mcp';
			}
			public function get_name() {
				return 'other/thing';
			}
		};
		// phpcs:enable
		$filtered = blu_filter_abilities_by_namespace( array( $match, $no_match ), 'blu' );
		$this->assertCount( 1, $filtered );
		$this->assertSame( $match, $filtered[0] );
	}

	/**
	 * Verifies blu_get_abilities_by_namespace returns array.
	 *
	 * @return void
	 */
	public function test_blu_get_abilities_by_namespace_returns_array() {
		$abilities = blu_get_abilities_by_namespace( 'blu' );
		$this->assertIsArray( $abilities );
	}
}
