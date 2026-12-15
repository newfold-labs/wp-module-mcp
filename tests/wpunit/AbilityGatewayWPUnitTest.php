<?php

namespace BLU;

use BLU\Abilities\AbilityGateway;

/**
 * Tests for AbilityGateway.
 *
 * @covers \BLU\Abilities\AbilityGateway
 */
class AbilityGatewayWPUnitTest extends \lucatume\WPBrowser\TestCase\WPTestCase {

	/** Successful BLU envelopes must remain successful MCP tool calls. */
	public function test_gateway_success_envelope_is_not_an_mcp_tool_error(): void {
		$this->register_test_ability(
			'blu/envelope-success',
			'blu-mcp',
			function () {
				return array(
					'statusCode' => 200,
					'status'     => 'success',
					'message'    => array( 'id' => 99 ),
				);
			}
		);
		$this->register_gateway();
		$adapter = new \WP\MCP\Core\McpServer( 'blu-mcp', 'blu', 'mcp-test', 'test', 'test', '1.0', array(), null, null, array( 'blu/call-ability' ) );
		$schema  = \WP\McpSchema\Schemas::create()->forVersion( \WP\McpSchema\Schemas::V2025_11_25 );
		$request = $schema->fromArray(
			\WP\McpSchema\Record\CallToolRequest::class,
			array(
				'jsonrpc' => '2.0',
				'id'      => 1,
				'method'  => 'tools/call',
				'params'  => array(
					'name'      => 'blu-call-ability',
					'arguments' => array( 'ability_name' => 'blu-envelope-success' ),
				),
			)
		);
		$context = new \WP\MCP\Core\McpRequestContext( $schema, new \stdClass(), null, 'test' );
		$result  = ( new \WP\MCP\Handlers\Tools\ToolsHandler( $adapter ) )->call_tool( $request, $context );
		$this->assertFalse( $result['isError'] );
	}

	/** Legacy error envelopes from delegated abilities must surface as MCP isError. */
	public function test_gateway_error_envelope_is_an_mcp_tool_error(): void {
		$this->register_test_ability(
			'blu/envelope-failure',
			'blu-mcp',
			function () {
				return array(
					'statusCode' => 400,
					'status'     => 'error',
					'message'    => 'Unsupported file type.',
				);
			}
		);
		$this->register_gateway();
		$adapter = new \WP\MCP\Core\McpServer( 'blu-mcp', 'blu', 'mcp-test', 'test', 'test', '1.0', array(), null, null, array( 'blu/call-ability' ) );
		$schema  = \WP\McpSchema\Schemas::create()->forVersion( \WP\McpSchema\Schemas::V2025_11_25 );
		$request = $schema->fromArray(
			\WP\McpSchema\Record\CallToolRequest::class,
			array(
				'jsonrpc' => '2.0',
				'id'      => 1,
				'method'  => 'tools/call',
				'params'  => array(
					'name'      => 'blu-call-ability',
					'arguments' => array( 'ability_name' => 'blu-envelope-failure' ),
				),
			)
		);
		$context = new \WP\MCP\Core\McpRequestContext( $schema, new \stdClass(), null, 'test' );
		$result  = ( new \WP\MCP\Handlers\Tools\ToolsHandler( $adapter ) )->call_tool( $request, $context );
		$this->assertTrue( $result['isError'] );
		$this->assertSame( 'Unsupported file type.', $result['content'][0]['text'] );
	}

	/** Coerced 5xx envelopes are MCP errors with redacted gateway messages. */
	public function test_gateway_envelope_5xx_is_redacted_mcp_tool_error(): void {
		$this->register_test_ability(
			'blu/envelope-5xx',
			'blu-mcp',
			function () {
				return array(
					'statusCode' => 500,
					'status'     => 'error',
					'message'    => 'Internal SQL details must not leak.',
				);
			}
		);
		$this->register_gateway();
		$adapter = new \WP\MCP\Core\McpServer( 'blu-mcp', 'blu', 'mcp-test', 'test', 'test', '1.0', array(), null, null, array( 'blu/call-ability' ) );
		$schema  = \WP\McpSchema\Schemas::create()->forVersion( \WP\McpSchema\Schemas::V2025_11_25 );
		$request = $schema->fromArray(
			\WP\McpSchema\Record\CallToolRequest::class,
			array(
				'jsonrpc' => '2.0',
				'id'      => 1,
				'method'  => 'tools/call',
				'params'  => array(
					'name'      => 'blu-call-ability',
					'arguments' => array( 'ability_name' => 'blu-envelope-5xx' ),
				),
			)
		);
		$context = new \WP\MCP\Core\McpRequestContext( $schema, new \stdClass(), null, 'test' );
		$result  = ( new \WP\MCP\Handlers\Tools\ToolsHandler( $adapter ) )->call_tool( $request, $context );
		$this->assertTrue( $result['isError'] );
		$this->assertSame( 'Ability execution failed.', $result['content'][0]['text'] );
	}

	/** The adapter exposes an unknown delegated ability as an MCP tool error. */
	public function test_gateway_failure_is_an_mcp_tool_error(): void {
		$this->register_test_ability(
			'blu/rest-failure',
			'blu-mcp',
			function () {
				return blu_standardize_rest_response(
					new \WP_REST_Response(
						array(
							'code'    => 'not_found',
							'message' => 'Missing',
						),
						404
					)
				);
			}
		);
		$this->register_gateway();
		$adapter = new \WP\MCP\Core\McpServer( 'blu-mcp', 'blu', 'mcp-test', 'test', 'test', '1.0', array(), null, null, array( 'blu/call-ability' ) );
		$schema  = \WP\McpSchema\Schemas::create()->forVersion( \WP\McpSchema\Schemas::V2025_11_25 );
		$request = $schema->fromArray(
			\WP\McpSchema\Record\CallToolRequest::class,
			array(
				'jsonrpc' => '2.0',
				'id'      => 1,
				'method'  => 'tools/call',
				'params'  => array(
					'name'      => 'blu-call-ability',
					'arguments' => array( 'ability_name' => 'blu-nonexistent' ),
				),
			)
		);
		$context = new \WP\MCP\Core\McpRequestContext( $schema, new \stdClass(), null, 'test' );
		$result  = ( new \WP\MCP\Handlers\Tools\ToolsHandler( $adapter ) )->call_tool( $request, $context );
		$this->assertTrue( $result['isError'] );
		$this->assertSame( 'Ability not found or not available.', $result['content'][0]['text'] );
		$request = $schema->fromArray(
			\WP\McpSchema\Record\CallToolRequest::class,
			array(
				'jsonrpc' => '2.0',
				'id'      => 2,
				'method'  => 'tools/call',
				'params'  => array(
					'name'      => 'blu-call-ability',
					'arguments' => array( 'ability_name' => 'blu-rest-failure' ),
				),
			)
		);
		$result  = ( new \WP\MCP\Handlers\Tools\ToolsHandler( $adapter ) )->call_tool( $request, $context );
		$this->assertTrue( $result['isError'] );
		$this->assertSame( 'Missing', $result['content'][0]['text'] );
	}

	/** Binary image results must survive gateway serialization. */
	public function test_gateway_returns_binary_image_as_mcp_content(): void {
		$bytes = "\x89PNG\r\n\x1a\n";
		$this->register_test_ability(
			'blu/image-fixture',
			'blu-mcp',
			fn() => blu_prepare_ability_response(
				200,
				array(
					'results'  => $bytes,
					'type'     => 'image',
					'mimeType' => 'image/png',
				)
			)
		);
		$this->register_gateway();
		$adapter = new \WP\MCP\Core\McpServer( 'blu-mcp', 'blu', 'mcp-test', 'test', 'test', '1.0', array(), null, null, array( 'blu/call-ability' ) );
		$schema  = \WP\McpSchema\Schemas::create()->forVersion( \WP\McpSchema\Schemas::V2025_11_25 );
		$request = $schema->fromArray(
			\WP\McpSchema\Record\CallToolRequest::class,
			array(
				'jsonrpc' => '2.0',
				'id'      => 1,
				'method'  => 'tools/call',
				'params'  => array(
					'name'      => 'blu-call-ability',
					'arguments' => array( 'ability_name' => 'blu-image-fixture' ),
				),
			)
		);
		$context = new \WP\MCP\Core\McpRequestContext( $schema, new \stdClass(), null, 'test' );
		$result  = ( new \WP\MCP\Handlers\Tools\ToolsHandler( $adapter ) )->call_tool( $request, $context );
		$this->assertFalse( $result['isError'] );
		$this->assertSame( 'image', $result['content'][0]['type'] );
		$this->assertSame( $bytes, base64_decode( $result['content'][0]['data'], true ) );
	}

	/**
	 * Names of abilities registered during tests that need cleanup.
	 *
	 * @var string[]
	 */
	private $registered_abilities = array();

	/**
	 * Temporary callbacks on wp_abilities_api_init (must be removed after do_action).
	 *
	 * @var callable[]
	 */
	private $test_ability_hooks = array();

	/**
	 * Set up test fixtures.
	 *
	 * WordPress 6.9+ requires abilities to be registered during the
	 * {@see 'wp_abilities_api_init'} action. Instantiating {@see AbilityGateway}
	 * after that action has finished causes registration to fail. Tests register
	 * via {@see self::register_gateway()} which hooks into that action and runs
	 * {@see do_action( 'wp_abilities_api_init' )} — do not fire that action here.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		if ( ! function_exists( 'wp_register_ability' ) ) {
			$this->markTestSkipped( 'WP Abilities API is not available.' );
		}

		// Need an administrator for permission checks (edit_posts capability).
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );

		$this->ensure_test_ability_categories();
	}

	/**
	 * Registers ability categories used by the gateway and test abilities.
	 *
	 * WordPress only runs {@see 'wp_abilities_api_categories_init'} when the
	 * categories registry is first bootstrapped. Manual {@see do_action()} does not
	 * use the same bootstrap path, and {@see wp_register_ability_category()} only
	 * works during that hook. For tests we register directly on the registry after
	 * {@see 'init'} (mirrors McpServer::register_ability_categories).
	 *
	 * @return void
	 */
	private function ensure_test_ability_categories(): void {
		$registry = \WP_Ability_Categories_Registry::get_instance();
		if ( ! $registry ) {
			return;
		}

		$categories = array(
			'blu-mcp'        => array(
				'label'       => 'Bluehost MCP',
				'description' => 'Bluehost-specific abilities for use with MCP',
			),
			'other-category' => array(
				'label'       => 'Other',
				'description' => 'Test category',
			),
			'yoast-seo'      => array(
				'label'       => 'Yoast SEO',
				'description' => 'Yoast SEO abilities',
			),
			'woocommerce'    => array(
				'label'       => 'WooCommerce',
				'description' => 'WooCommerce abilities',
			),
		);

		foreach ( $categories as $slug => $args ) {
			if ( $registry->is_registered( $slug ) ) {
				continue;
			}
			$registry->register( $slug, $args );
		}
	}

	/**
	 * Clean up abilities registered during tests.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		$registry = \WP_Abilities_Registry::get_instance();
		foreach ( $this->registered_abilities as $name ) {
			if ( $registry && $registry->is_registered( $name ) ) {
				blu_unregister_ability( $name );
			}
		}
		$this->registered_abilities = array();
		parent::tear_down();
	}

	/**
	 * Register the gateway abilities and track them for cleanup.
	 *
	 * @return void
	 */
	private function register_gateway(): void {
		$gateway_cb = function () {
			new AbilityGateway();
		};
		add_action( 'wp_abilities_api_init', $gateway_cb, 10 );

		// First WP_Abilities_Registry::get_instance() fires wp_abilities_api_init internally.
		// If the registry was already bootstrapped earlier in the request, get_instance() does not
		// fire the action again — run it manually so our hooks execute.
		$abilities_init_count_before = did_action( 'wp_abilities_api_init' );
		$abilities_registry          = \WP_Abilities_Registry::get_instance();
		if (
			$abilities_registry
			&& did_action( 'wp_abilities_api_init' ) === $abilities_init_count_before
		) {
			do_action( 'wp_abilities_api_init', $abilities_registry );
		}

		remove_action( 'wp_abilities_api_init', $gateway_cb, 10 );
		foreach ( $this->test_ability_hooks as $tb ) {
			remove_action( 'wp_abilities_api_init', $tb, 5 );
		}
		$this->test_ability_hooks = array();

		$this->registered_abilities = array_merge(
			$this->registered_abilities,
			array( 'blu/list-abilities', 'blu/get-ability-schema', 'blu/call-ability' )
		);
	}

	/**
	 * Register a test ability and track it for cleanup.
	 *
	 * @param string        $name        Ability name.
	 * @param string        $category    Ability category.
	 * @param callable      $execute     Execute callback.
	 * @param string        $label        Optional label, defaults to 'Test Ability'.
	 * @param string        $description  Optional description, defaults to 'A test ability'.
	 * @param array         $meta         Optional ability metadata.
	 * @param array|null    $input_schema Optional input schema, defaults to a bare object.
	 * @param callable|null $permission   Optional permission callback, defaults to allow.
	 * @param array|null    $output_schema Optional output schema, defaults to none.
	 *
	 * @return void
	 */
	private function register_test_ability( string $name, string $category, callable $execute, string $label = 'Test Ability', string $description = 'A test ability', array $meta = array(), ?array $input_schema = null, ?callable $permission = null, ?array $output_schema = null ): void {
		$cb = function () use ( $name, $category, $execute, $label, $description, $meta, $input_schema, $permission, $output_schema ) {
			$args = array(
				'label'               => $label,
				'description'         => $description,
				'category'            => $category,
				'input_schema'        => $input_schema ?? array( 'type' => 'object' ),
				'execute_callback'    => $execute,
				'permission_callback' => $permission ?? fn() => true,
				'meta'                => $meta,
			);
			if ( null !== $output_schema ) {
				$args['output_schema'] = $output_schema;
			}
			blu_register_ability( $name, $args );
		};
		add_action( 'wp_abilities_api_init', $cb, 5 );
		$this->test_ability_hooks[]   = $cb;
		$this->registered_abilities[] = $name;
	}

	/**
	 * Verifies AbilityGateway class exists.
	 *
	 * @return void
	 */
	public function test_class_exists() {
		$this->assertTrue( class_exists( AbilityGateway::class ) );
	}

	/**
	 * Verifies gateway registers blu/list-abilities.
	 *
	 * @return void
	 */
	public function test_registers_list_abilities() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/list-abilities' );
		$this->assertNotNull( $ability );
		$this->assertSame( 'List Abilities', $ability->get_label() );
		$this->assertSame( 'blu-mcp', $ability->get_category() );
	}

	/**
	 * Verifies gateway registers blu/get-ability-schema.
	 *
	 * @return void
	 */
	public function test_registers_get_ability_schema() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/get-ability-schema' );
		$this->assertNotNull( $ability );
		$this->assertSame( 'Get Ability Schema', $ability->get_label() );
		$this->assertSame( 'blu-mcp', $ability->get_category() );
	}

	/**
	 * Verifies gateway registers blu/call-ability.
	 *
	 * @return void
	 */
	public function test_registers_call_ability() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/call-ability' );
		$this->assertNotNull( $ability );
		$this->assertSame( 'Call Ability', $ability->get_label() );
		$this->assertSame( 'blu-mcp', $ability->get_category() );
	}

	/**
	 * Verifies blu/list-abilities has readonly annotations.
	 *
	 * @return void
	 */
	public function test_list_abilities_has_readonly_annotations() {
		$this->register_gateway();
		$ability     = blu_get_ability( 'blu/list-abilities' );
		$annotations = $ability->get_meta_item( 'annotations' );
		$this->assertTrue( $annotations['readonly'] );
		$this->assertFalse( $annotations['destructive'] );
		$this->assertTrue( $annotations['idempotent'] );
	}

	/**
	 * Verifies blu/get-ability-schema has readonly annotations.
	 *
	 * @return void
	 */
	public function test_get_ability_schema_has_readonly_annotations() {
		$this->register_gateway();
		$ability     = blu_get_ability( 'blu/get-ability-schema' );
		$annotations = $ability->get_meta_item( 'annotations' );
		$this->assertTrue( $annotations['readonly'] );
		$this->assertFalse( $annotations['destructive'] );
		$this->assertTrue( $annotations['idempotent'] );
	}

	/**
	 * Verifies blu/call-ability has conservative annotations.
	 *
	 * @return void
	 */
	public function test_call_ability_has_conservative_annotations() {
		$this->register_gateway();
		$ability     = blu_get_ability( 'blu/call-ability' );
		$annotations = $ability->get_meta_item( 'annotations' );
		$this->assertFalse( $annotations['readonly'] );
		$this->assertTrue( $annotations['destructive'] );
		$this->assertFalse( $annotations['idempotent'] );
	}

	/**
	 * Verifies blu/get-ability-schema input_schema requires ability_name.
	 *
	 * @return void
	 */
	public function test_get_ability_schema_requires_ability_name() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/get-ability-schema' );
		$schema  = $ability->get_input_schema();
		$this->assertContains( 'ability_name', $schema['required'] );
	}

	/**
	 * Verifies blu/call-ability input_schema requires ability_name.
	 *
	 * @return void
	 */
	public function test_call_ability_requires_ability_name() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/call-ability' );
		$schema  = $ability->get_input_schema();
		$this->assertContains( 'ability_name', $schema['required'] );
	}

	/**
	 * Verifies blu/list-abilities input_schema has search + name_prefix filters and rejects unknown fields.
	 *
	 * @return void
	 */
	public function test_list_abilities_has_filter_properties() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/list-abilities' );
		$schema  = $ability->get_input_schema();

		$this->assertArrayHasKey( 'search', $schema['properties'] );
		$this->assertSame( 'string', $schema['properties']['search']['type'] );

		$this->assertArrayHasKey( 'name_prefix', $schema['properties'] );
		$this->assertSame( 'string', $schema['properties']['name_prefix']['type'] );

		$this->assertArrayNotHasKey( 'namespace', $schema['properties'] );

		$this->assertArrayHasKey( 'additionalProperties', $schema );
		$this->assertFalse( $schema['additionalProperties'] );
	}

	/**
	 * Verifies blu/call-ability input_schema has parameters property.
	 *
	 * @return void
	 */
	public function test_call_ability_has_parameters_property() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/call-ability' );
		$schema  = $ability->get_input_schema();
		$this->assertArrayHasKey( 'parameters', $schema['properties'] );
		$this->assertSame( 'object', $schema['properties']['parameters']['type'] );
	}

	/**
	 * Verifies blu_mcp_allowed_namespaces filter is called with defaults.
	 *
	 * @return void
	 */
	public function test_allowed_namespaces_filter() {
		$this->register_gateway();
		$filter_called = false;
		$callback      = function ( $namespaces ) use ( &$filter_called ) {
			$filter_called = true;
			$this->assertIsArray( $namespaces );
			$this->assertContains( 'blu/', $namespaces );
			return $namespaces;
		};
		add_filter( 'blu_mcp_allowed_namespaces', $callback );

		$ability = blu_get_ability( 'blu/list-abilities' );
		$ability->execute( array() );
		$this->assertTrue( $filter_called );
		remove_filter( 'blu_mcp_allowed_namespaces', $callback );
	}

	/**
	 * Verifies blu_mcp_allowed_categories filter is called with defaults.
	 *
	 * @return void
	 */
	public function test_allowed_categories_filter() {
		$this->register_gateway();
		$filter_called = false;
		$callback      = function ( $categories ) use ( &$filter_called ) {
			$filter_called = true;
			$this->assertIsArray( $categories );
			$this->assertContains( 'blu-mcp', $categories );
			return $categories;
		};
		add_filter( 'blu_mcp_allowed_categories', $callback );

		$ability = blu_get_ability( 'blu/list-abilities' );
		$ability->execute( array() );
		$this->assertTrue( $filter_called );
		remove_filter( 'blu_mcp_allowed_categories', $callback );
	}

	/**
	 * Verifies get-ability-schema returns 404 for non-existent ability.
	 *
	 * @return void
	 */
	public function test_get_ability_schema_returns_404_for_unknown_ability() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/get-ability-schema' );
		$result  = $ability->execute( array( 'ability_name' => 'nonexistent/tool' ) );
		$this->assertSame( 404, $result->get_error_data()['status'] );
		$this->assertWPError( $result );
	}

	/**
	 * Verifies call-ability returns 404 for non-whitelisted ability.
	 *
	 * @return void
	 */
	public function test_call_ability_returns_404_for_non_whitelisted_ability() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/call-ability' );
		$result  = $ability->execute( array( 'ability_name' => 'nonexistent/tool' ) );
		$this->assertWPError( $result );
		$this->assertSame( 'blu_ability_not_found', $result->get_error_code() );
		$this->assertSame( array( 'status' => 404 ), $result->get_error_data() );
	}

	/**

	 * Gateway results must be JSON objects for MCP structuredContent.
	 *
	 * @return void
	 */
	public function test_call_ability_wraps_list_result_for_mcp() {
		$this->register_test_ability( 'blu/list-result', 'blu-mcp', fn() => array( array( 'id' => 1 ) ) );
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute( array( 'ability_name' => 'blu-list-result' ) );
		$this->assertSame( array( 'result' => array( array( 'id' => 1 ) ) ), $result );
	}

	/**
	 * Scalars and empty lists also need an object-shaped MCP result.
	 *
	 * @return void
	 */
	public function test_call_ability_wraps_scalar_and_empty_list_results_for_mcp() {
		$this->register_test_ability( 'blu/scalar-result', 'blu-mcp', fn() => true );
		$this->register_test_ability( 'blu/empty-result', 'blu-mcp', fn() => array() );
		$this->register_gateway();

		$gateway = blu_get_ability( 'blu/call-ability' );
		$this->assertSame( array( 'result' => true ), $gateway->execute( array( 'ability_name' => 'blu-scalar-result' ) ) );
		$this->assertSame( array( 'result' => array() ), $gateway->execute( array( 'ability_name' => 'blu-empty-result' ) ) );
	}

	/**
	 * Existing object-shaped ability results retain their contract.
	 *
	 * @return void
	 */
	public function test_call_ability_preserves_object_result_for_mcp() {
		$this->register_test_ability( 'blu/object-result', 'blu-mcp', fn() => array( 'id' => 1 ) );
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute( array( 'ability_name' => 'blu-object-result' ) );
		$this->assertSame( array( 'id' => 1 ), $result );
	}

	/** Sparse numeric keys serialize as a JSON object and retain their keys. */
	public function test_call_ability_preserves_sparse_numeric_keyed_object() {
		$expected = array( 42 => array( 'id' => 42 ) );
		$this->register_test_ability( 'blu/id-keyed-result', 'blu-mcp', fn() => $expected );
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute( array( 'ability_name' => 'blu-id-keyed-result' ) );
		$this->assertSame( $expected, $result );
		$this->assertSame( '{"42":{"id":42}}', wp_json_encode( $result ) );
	}

	/** Null has no object shape and needs the same envelope as other scalars. */
	public function test_call_ability_wraps_null_result_for_mcp() {
		$this->register_test_ability( 'blu/null-result', 'blu-mcp', fn() => null );
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute( array( 'ability_name' => 'blu-null-result' ) );
		$this->assertSame( array( 'result' => null ), $result );
	}

	/** A PHP object must become an adapter-compatible array with the same JSON shape. */
	public function test_call_ability_converts_object_result_for_mcp_adapter() {
		$this->register_test_ability( 'blu/php-object-result', 'blu-mcp', fn() => (object) array( 'id' => 42 ) );
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute( array( 'ability_name' => 'blu-php-object-result' ) );
		$this->assertSame( array( 'id' => 42 ), $result );
		$this->assertSame( '{"id":42}', wp_json_encode( $result ) );
	}

	/** JsonSerializable can produce a scalar even though the PHP value is an object. */
	public function test_call_ability_wraps_json_serializable_scalar_result() {
		$serializable = new class() implements \JsonSerializable {
			/** Return a scalar JSON value. */
			public function jsonSerialize() {
				return 'value';
			}
		};
		$this->register_test_ability( 'blu/serializable-scalar', 'blu-mcp', fn() => $serializable );
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute( array( 'ability_name' => 'blu-serializable-scalar' ) );
		$this->assertSame( array( 'result' => 'value' ), $result );
	}

	/** JsonSerializable object output keeps its existing JSON object contract. */
	public function test_call_ability_preserves_json_serializable_object_result() {
		$serializable = new class() implements \JsonSerializable {
			/** Return an object-shaped JSON value. */
			public function jsonSerialize() {
				return (object) array( 'id' => 42 );
			}
		};
		$this->register_test_ability( 'blu/serializable-object', 'blu-mcp', fn() => $serializable );
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute( array( 'ability_name' => 'blu-serializable-object' ) );
		$this->assertSame( array( 'id' => 42 ), $result );
		$this->assertSame( '{"id":42}', wp_json_encode( $result ) );
	}

	/** Empty PHP objects cannot be represented as nonempty adapter arrays. */
	public function test_call_ability_wraps_empty_object_result() {
		$this->register_test_ability( 'blu/empty-object', 'blu-mcp', fn() => new \stdClass() );
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute( array( 'ability_name' => 'blu-empty-object' ) );
		$this->assertSame( array( 'result' => array() ), $result );
	}

	/** An unserializable result yields a safe error object instead of breaking MCP. */
	public function test_call_ability_handles_unserializable_object_result() {
		$recursive       = new \stdClass();
		$recursive->self = $recursive;
		$this->register_test_ability( 'blu/recursive-object', 'blu-mcp', fn() => $recursive );
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute( array( 'ability_name' => 'blu-recursive-object' ) );
		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 500 ), $result->get_error_data() );
		$this->assertSame( 'Ability execution failed.', $result->get_error_message() );
	}

	/**
	 * A schema violation is the caller's fault and the message says how to fix
	 * it, so it must arrive as a 400 with that reason intact.
	 *
	 * The Abilities API reports it as the slug `ability_invalid_input` with no
	 * status attached. A slug is not an int, so without an explicit mapping it
	 * falls through to 500 and the 5xx redaction replaces the reason with
	 * "Ability execution failed." The caller is then told only that something
	 * broke, which is the one thing it cannot act on.
	 *
	 * @return void
	 */
	public function test_call_ability_surfaces_invalid_input_as_400_with_reason() {
		$this->register_test_ability(
			'blu/test-requires-widget',
			'blu-mcp',
			fn() => blu_prepare_ability_response( 200, 'never reached' ),
			'Test Ability',
			'A test ability',
			array(),
			array(
				'type'       => 'object',
				'properties' => array( 'widget' => array( 'type' => 'string' ) ),
				'required'   => array( 'widget' ),
			)
		);
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute(
			array(
				'ability_name' => 'blu-test-requires-widget',
				'parameters'   => array(),
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 400 ), $result->get_error_data(), 'A schema violation must not be reported as a server error.' );
		$this->assertStringContainsString( 'widget', $result->get_error_message(), 'The reason must survive so the caller can correct the call.' );
	}

	/**
	 * A permission denial is likewise actionable and must not be flattened into
	 * an opaque 500.
	 *
	 * @return void
	 */
	public function test_call_ability_surfaces_permission_denial_as_403() {
		$this->register_test_ability(
			'blu/test-denied',
			'blu-mcp',
			fn() => blu_prepare_ability_response( 200, 'never reached' ),
			'Test Ability',
			'A test ability',
			array(),
			null,
			fn() => false
		);
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute(
			array(
				'ability_name' => 'blu-test-denied',
				'parameters'   => array(),
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 403 ), $result->get_error_data(), 'A denial must not be reported as a server error.' );
	}

	/**
	 * The redaction this change works around still has to hold: a genuine
	 * server-side failure may carry paths, SQL or credentials in its message,
	 * and none of that may reach the caller.
	 *
	 * @return void
	 */
	public function test_call_ability_still_redacts_genuine_server_errors() {
		$this->register_test_ability(
			'blu/test-explodes',
			'blu-mcp',
			fn() => new \WP_Error(
				'some_internal_explosion',
				'/var/www/secret/config.php line 42: credentials hunter2',
				array( 'status' => 500 )
			)
		);
		$this->register_gateway();

		$result = blu_get_ability( 'blu/call-ability' )->execute(
			array(
				'ability_name' => 'blu-test-explodes',
				'parameters'   => array(),
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 500 ), $result->get_error_data() );
		$this->assertSame( 'Ability execution failed.', $result->get_error_message(), 'A 5xx message must stay redacted.' );
		$this->assertStringNotContainsString( 'hunter2', $result->get_error_message() );
	}

	/**
	 * Verifies list-abilities returns success response.
	 *
	 * @return void
	 */
	public function test_list_abilities_returns_success() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/list-abilities' );
		$result  = $ability->execute( array() );
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'success', $result['status'] );
		$this->assertIsArray( $result['message'] );
	}

	/** Discovery uses a short summary while schema lookup retains full guidance. */
	public function test_discovery_summary_does_not_replace_full_schema_description() {
		$this->register_test_ability(
			'blu/long-guidance',
			'blu-mcp',
			function () {
				return true;
			},
			'Long Guidance',
			'Full detailed instructions for this ability.',
			array( 'mcp' => array( 'summary' => 'Short discovery summary.' ) )
		);
		$this->register_gateway();
		$listed = blu_get_ability( 'blu/list-abilities' )->execute( array( 'name_prefix' => 'blu-long-guidance' ) );
		$this->assertSame( 'Short discovery summary.', $listed['message'][0]['description'] );
		$schema = blu_get_ability( 'blu/get-ability-schema' )->execute( array( 'ability_name' => 'blu-long-guidance' ) );
		$this->assertSame( 'Full detailed instructions for this ability.', $schema['message']['description'] );
	}

	/** The advertised gateway description must explain how to find REST abilities. */
	public function test_gateway_descriptions_explain_rest_discovery() {
		$this->register_gateway();
		$list_description = blu_get_ability( 'blu/list-abilities' )->get_description();
		$call_description = blu_get_ability( 'blu/call-ability' )->get_description();
		$this->assertStringContainsString( 'REST API', $list_description );
		$this->assertStringContainsString( 'blu-list-api-functions', $list_description );
		$this->assertStringContainsString( 'blu-call-ability', $call_description );
		$this->assertStringContainsString( 'blu-run-api-function', $call_description );
		$this->assertStringContainsString( 'do not repeat', strtolower( $list_description ) );
		$this->assertStringContainsString( 'blu-add-page-to-menu', $list_description );
	}

	/**
	 * Verifies list-abilities excludes gateway tools (they are already in tools/list).
	 *
	 * @return void
	 */
	public function test_list_abilities_excludes_gateway_tools() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/list-abilities' );
		$result  = $ability->execute( array() );
		$names   = array_column( $result['message'], 'name' );
		$this->assertNotContains( 'blu-list-abilities', $names );
		$this->assertNotContains( 'blu-get-ability-schema', $names );
		$this->assertNotContains( 'blu-call-ability', $names );
	}

	/**
	 * Verifies list-abilities entries have expected keys, no input_schema, and no namespace field.
	 *
	 * @return void
	 */
	public function test_list_abilities_entries_have_expected_keys() {
		$this->register_test_ability(
			'blu/test-keys',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			}
		);
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/list-abilities' );
		$result  = $ability->execute( array() );
		$this->assertNotEmpty( $result['message'] );
		$entry = $result['message'][0];
		$this->assertArrayHasKey( 'name', $entry );
		$this->assertArrayHasKey( 'label', $entry );
		$this->assertArrayHasKey( 'description', $entry );
		$this->assertArrayHasKey( 'annotations', $entry );
		$this->assertArrayNotHasKey( 'namespace', $entry );
		$this->assertArrayNotHasKey( 'input_schema', $entry );
	}

	/**
	 * Verifies list-abilities name_prefix filter narrows to matching hyphen-form names.
	 *
	 * @return void
	 */
	public function test_list_abilities_name_prefix_filter() {
		$this->register_test_ability(
			'blu/widget-foo',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			}
		);
		$this->register_test_ability(
			'blu/widget-bar',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			}
		);
		$this->register_test_ability(
			'blu/something-else',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			}
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/list-abilities' );
		$result  = $ability->execute( array( 'name_prefix' => 'blu-widget' ) );
		$names   = array_column( $result['message'], 'name' );

		$this->assertContains( 'blu-widget-foo', $names );
		$this->assertContains( 'blu-widget-bar', $names );
		$this->assertNotContains( 'blu-something-else', $names );
		foreach ( $names as $name ) {
			$this->assertStringStartsWith( 'blu-widget', $name );
		}
	}

	/**
	 * Verifies name_prefix normalizes slash form ("blu/widget") to hyphen form ("blu-widget").
	 *
	 * @return void
	 */
	public function test_list_abilities_name_prefix_normalizes_slash_form() {
		$this->register_test_ability(
			'blu/widget-foo',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			}
		);
		$this->register_gateway();

		$ability       = blu_get_ability( 'blu/list-abilities' );
		$names_slash   = array_column( $ability->execute( array( 'name_prefix' => 'blu/widget' ) )['message'], 'name' );
		$names_hyphen  = array_column( $ability->execute( array( 'name_prefix' => 'blu-widget' ) )['message'], 'name' );
		$names_trailed = array_column( $ability->execute( array( 'name_prefix' => 'blu/widget-' ) )['message'], 'name' );

		sort( $names_slash );
		sort( $names_hyphen );
		sort( $names_trailed );

		$this->assertSame( $names_hyphen, $names_slash );
		$this->assertSame( $names_hyphen, $names_trailed );
		$this->assertContains( 'blu-widget-foo', $names_hyphen );
	}

	/**
	 * Verifies list-abilities search filter matches across name, label, and description.
	 *
	 * @return void
	 */
	public function test_list_abilities_search_filter() {
		$this->register_test_ability(
			'blu/alpha-tool',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			},
			'Alpha Tool',
			'Manages widgets and gadgets.'
		);
		$this->register_test_ability(
			'blu/bravo-tool',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			},
			'Bravo Tool',
			'Manages sprockets only.'
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/list-abilities' );

		// Match by description substring.
		$names_widgets = array_column( $ability->execute( array( 'search' => 'widget' ) )['message'], 'name' );
		$this->assertContains( 'blu-alpha-tool', $names_widgets );
		$this->assertNotContains( 'blu-bravo-tool', $names_widgets );

		// Match by label substring, case-insensitive.
		$names_bravo = array_column( $ability->execute( array( 'search' => 'BRAVO' ) )['message'], 'name' );
		$this->assertContains( 'blu-bravo-tool', $names_bravo );
		$this->assertNotContains( 'blu-alpha-tool', $names_bravo );

		// Match by name substring.
		$names_alpha = array_column( $ability->execute( array( 'search' => 'alpha' ) )['message'], 'name' );
		$this->assertContains( 'blu-alpha-tool', $names_alpha );
	}

	/**
	 * Verifies search + name_prefix compose with AND semantics (intersection, not union).
	 *
	 * @return void
	 */
	public function test_list_abilities_search_and_name_prefix_compose() {
		$this->register_test_ability(
			'blu/widget-alpha',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			},
			'Widget Alpha',
			'Alpha description.'
		);
		$this->register_test_ability(
			'blu/widget-bravo',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			},
			'Widget Bravo',
			'Bravo description.'
		);
		$this->register_test_ability(
			'blu/sprocket-alpha',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			},
			'Sprocket Alpha',
			'Alpha description.'
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/list-abilities' );
		$names   = array_column(
			$ability->execute(
				array(
					'name_prefix' => 'blu-widget',
					'search'      => 'alpha',
				)
			)['message'],
			'name'
		);

		$this->assertContains( 'blu-widget-alpha', $names );
		$this->assertNotContains( 'blu-widget-bravo', $names );
		$this->assertNotContains( 'blu-sprocket-alpha', $names );
	}

	/**
	 * Verifies empty filter input returns the full whitelisted catalog (back-compat for no-arg callers
	 * who pass `arguments: {}` over the wire — i.e. an empty object, not a literal PHP null).
	 *
	 * @return void
	 */
	public function test_list_abilities_no_filters_returns_full_catalog() {
		$this->register_test_ability(
			'blu/anything',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			}
		);
		$this->register_gateway();

		$ability    = blu_get_ability( 'blu/list-abilities' );
		$names_none = array_column( $ability->execute( array() )['message'], 'name' );

		$this->assertContains( 'blu-anything', $names_none );
	}

	/**
	 * Verifies get-ability-schema returns schema for a whitelisted ability.
	 *
	 * @return void
	 */
	public function test_get_ability_schema_returns_schema_for_gateway_tool() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/get-ability-schema' );
		$result  = $ability->execute( array( 'ability_name' => 'blu/list-abilities' ) );
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'blu-list-abilities', $result['message']['name'] );
		$this->assertArrayHasKey( 'input_schema', $result['message'] );
		$this->assertArrayHasKey( 'annotations', $result['message'] );
	}

	/**
	 * Verifies get-ability-schema accepts MCP hyphen ability_name.
	 *
	 * @return void
	 */
	public function test_get_ability_schema_accepts_mcp_hyphen_name() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/get-ability-schema' );
		$result  = $ability->execute( array( 'ability_name' => 'blu-list-abilities' ) );
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'blu-list-abilities', $result['message']['name'] );
	}

	/**
	 * Verifies hyphen in the segment after namespace (e.g. blu/add-cpt → blu-add-cpt) resolves correctly.
	 *
	 * @return void
	 */
	public function test_get_ability_schema_resolves_hyphen_after_namespace() {
		$this->register_test_ability(
			'blu/add-mock',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			}
		);
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/get-ability-schema' );
		$result  = $ability->execute( array( 'ability_name' => 'blu-add-mock' ) );
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'blu-add-mock', $result['message']['name'] );
	}

	/**
	 * Verifies get-ability-schema returns the output schema, including its field descriptions.
	 *
	 * @return void
	 */
	public function test_get_ability_schema_returns_output_schema() {
		$output_schema = array(
			'type'       => 'object',
			'properties' => array(
				'page_type' => array(
					'type'        => 'string',
					'description' => 'The stored page type. The front end may add more types.',
				),
			),
		);
		$this->register_test_ability(
			'blu/output-mock',
			'blu-mcp',
			function () {
				return array( 'page_type' => 'WebPage' );
			},
			'Test Ability',
			'A test ability',
			array(),
			null,
			null,
			$output_schema
		);
		$this->register_gateway();
		$result = blu_get_ability( 'blu/get-ability-schema' )->execute( array( 'ability_name' => 'blu-output-mock' ) );
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( $output_schema, $result['message']['output_schema'] );
	}

	/** The MCP adapter preserves output field guidance in the tool response. */
	public function test_output_schema_survives_mcp_tool_call(): void {
		$description   = 'The front end may add more page types.';
		$output_schema = array(
			'type'       => 'object',
			'properties' => array(
				'page_type' => array(
					'type'        => 'string',
					'description' => $description,
				),
			),
		);
		$this->register_test_ability( 'yoast-seo/output-mock', 'yoast-seo', fn() => array( 'page_type' => 'WebPage' ), 'Test', 'Test ability', array(), null, null, $output_schema );
		$this->register_gateway();
		$adapter = new \WP\MCP\Core\McpServer( 'blu-mcp', 'blu', 'mcp-test', 'test', 'test', '1.0', array(), null, null, array( 'blu/get-ability-schema' ) );
		$schema  = \WP\McpSchema\Schemas::create()->forVersion( \WP\McpSchema\Schemas::V2025_11_25 );
		$request = $schema->fromArray(
			\WP\McpSchema\Record\CallToolRequest::class,
			array(
				'jsonrpc' => '2.0',
				'id'      => 1,
				'method'  => 'tools/call',
				'params'  => array(
					'name'      => 'blu-get-ability-schema',
					'arguments' => array( 'ability_name' => 'yoast-seo-output-mock' ),
				),
			)
		);
		$context = new \WP\MCP\Core\McpRequestContext( $schema, new \stdClass(), null, 'test' );
		$result  = ( new \WP\MCP\Handlers\Tools\ToolsHandler( $adapter ) )->call_tool( $request, $context );
		$this->assertFalse( $result['isError'] );
		$payload = json_decode( wp_json_encode( $result['structuredContent'] ), true );
		$this->assertSame( $description, $payload['message']['output_schema']['properties']['page_type']['description'] );
	}

	/**
	 * Verifies get-ability-schema omits output_schema when the ability defines none.
	 *
	 * @return void
	 */
	public function test_get_ability_schema_omits_missing_output_schema() {
		$this->register_test_ability(
			'blu/no-output-mock',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			}
		);
		$this->register_gateway();
		$result = blu_get_ability( 'blu/get-ability-schema' )->execute( array( 'ability_name' => 'blu-no-output-mock' ) );
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertArrayNotHasKey( 'output_schema', $result['message'] );
	}

	/**
	 * Verifies list-abilities name field uses hyphen form only.
	 *
	 * @return void
	 */
	public function test_list_abilities_name_uses_hyphen_form() {
		$this->register_test_ability(
			'blu/test-hyphen',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'ok' );
			}
		);
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/list-abilities' );
		$result  = $ability->execute( array() );
		$this->assertNotEmpty( $result['message'] );
		foreach ( $result['message'] as $row ) {
			$this->assertArrayHasKey( 'name', $row );
			$this->assertStringNotContainsString( '/', $row['name'] );
		}
	}

	/**
	 * Verifies call-ability can execute a whitelisted ability.
	 *
	 * @return void
	 */
	public function test_call_ability_executes_whitelisted_ability() {
		$this->register_test_ability(
			'blu/test-echo',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'echo-ok' );
			}
		);
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/call-ability' );
		$result  = $ability->execute(
			array(
				'ability_name' => 'blu/test-echo',
				'parameters'   => array(),
			)
		);
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'success', $result['status'] );
	}

	/**
	 * Verifies call-ability accepts MCP hyphen ability_name.
	 *
	 * @return void
	 */
	public function test_call_ability_accepts_mcp_hyphen_name() {
		$this->register_test_ability(
			'blu/test-echo',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'echo-ok' );
			}
		);
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/call-ability' );
		$result  = $ability->execute(
			array(
				'ability_name' => 'blu-test-echo',
				'parameters'   => array(),
			)
		);
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'success', $result['status'] );
	}

	/**
	 * Verifies call-ability omits parameters key still delegates with an empty object (not null).
	 *
	 * @return void
	 */
	public function test_call_ability_omitted_parameters_normalizes_to_empty_object() {
		$this->register_test_ability(
			'blu/test-echo',
			'blu-mcp',
			function () {
				return blu_prepare_ability_response( 200, 'echo-ok' );
			}
		);
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/call-ability' );
		$result  = $ability->execute(
			array(
				'ability_name' => 'blu/test-echo',
			)
		);
		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'success', $result['status'] );
	}

	/**
	 * Verifies call-ability blocks calls to gateway tools (prevents recursion).
	 *
	 * @return void
	 */
	public function test_call_ability_blocks_gateway_tools() {
		$this->register_gateway();
		$ability = blu_get_ability( 'blu/call-ability' );

		// Self-call (would cause infinite recursion).
		$result = $ability->execute( array( 'ability_name' => 'blu-call-ability' ) );
		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 400 ), $result->get_error_data() );

		// Other gateway tools (slash form).
		$result = $ability->execute( array( 'ability_name' => 'blu/list-abilities' ) );
		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 400 ), $result->get_error_data() );

		// Other gateway tools (hyphen form).
		$result = $ability->execute( array( 'ability_name' => 'blu-get-ability-schema' ) );
		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 400 ), $result->get_error_data() );
	}

	/**
	 * Verifies non-whitelisted namespace abilities are excluded from list.
	 *
	 * @return void
	 */
	public function test_non_whitelisted_abilities_excluded_from_list() {
		$this->register_test_ability(
			'secret/hidden-tool',
			'other-category',
			function () {
				return blu_prepare_ability_response( 200, 'hidden' );
			}
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/list-abilities' );
		$result  = $ability->execute( array() );
		$names   = array_column( $result['message'], 'name' );
		$this->assertNotContains( 'secret-hidden-tool', $names );
	}

	/** WooCommerce's public native abilities should be reachable through the Bluehost gateway. */
	public function test_public_woocommerce_ability_is_listed_and_callable() {
		$this->register_test_ability(
			'woocommerce/products-list',
			'woocommerce',
			function () {
				return array( 'products' => array() );
			},
			'Products',
			'List products',
			array( 'mcp' => array( 'public' => true ) )
		);
		$this->register_gateway();
		$listed = blu_get_ability( 'blu/list-abilities' )->execute( array() );
		$this->assertContains( 'woocommerce-products-list', array_column( $listed['message'], 'name' ) );
		$called = blu_get_ability( 'blu/call-ability' )->execute(
			array(
				'ability_name' => 'woocommerce-products-list',
				'parameters'   => array(),
			)
		);
		$this->assertSame( array( 'products' => array() ), $called );
	}

	/** An explicitly private WooCommerce ability must stay hidden. */
	public function test_private_woocommerce_ability_is_not_listed() {
		$this->register_test_ability(
			'woocommerce/private-tool',
			'woocommerce',
			function () {
				return true;
			},
			'Private',
			'Private tool',
			array( 'mcp' => array( 'public' => false ) )
		);
		$this->register_test_ability(
			'woocommerce/unmarked-tool',
			'woocommerce',
			function () {
				return true;
			}
		);
		$this->register_gateway();
		$listed = blu_get_ability( 'blu/list-abilities' )->execute( array() );
		$this->assertNotContains( 'woocommerce-private-tool', array_column( $listed['message'], 'name' ) );
		$this->assertNotContains( 'woocommerce-unmarked-tool', array_column( $listed['message'], 'name' ) );
	}

	/** The gateway must allow an authenticated reader to reach an ability's own permission check. */
	public function test_subscriber_can_call_permitted_ability() {
		$this->register_test_ability(
			'blu/public-read',
			'blu-mcp',
			function () {
				return array( 'ok' => true );
			}
		);
		$this->register_gateway();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$called = blu_get_ability( 'blu/call-ability' )->execute(
			array(
				'ability_name' => 'blu-public-read',
				'parameters'   => array(),
			)
		);
		$this->assertSame( array( 'ok' => true ), $called );
	}

	/**
	 * Yoast abilities are discoverable and executable through the gateway.
	 *
	 * @return void
	 */
	public function test_yoast_ability_is_available_through_gateway() {
		$this->register_test_ability(
			'yoast-seo/get-post-seo-data',
			'yoast-seo',
			function () {
				return array( 'seo_title' => 'Test title' );
			}
		);
		$this->register_gateway();

		$list  = blu_get_ability( 'blu/list-abilities' )->execute( array() );
		$names = array_column( $list['message'], 'name' );
		$this->assertContains( 'yoast-seo-get-post-seo-data', $names );

		$schema = blu_get_ability( 'blu/get-ability-schema' )->execute(
			array( 'ability_name' => 'yoast-seo-get-post-seo-data' )
		);
		$this->assertSame( 200, $schema['statusCode'] );

		$result = blu_get_ability( 'blu/call-ability' )->execute(
			array(
				'ability_name' => 'yoast-seo-get-post-seo-data',
				'parameters'   => array(),
			)
		);
		$this->assertSame( 'Test title', $result['seo_title'] );
	}

	/**
	 * Verifies get-ability-schema blocks non-whitelisted ability.
	 *
	 * @return void
	 */
	public function test_get_ability_schema_blocks_non_whitelisted() {
		$this->register_test_ability(
			'secret/hidden-tool',
			'other-category',
			function () {
				return blu_prepare_ability_response( 200, 'hidden' );
			}
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/get-ability-schema' );
		$result  = $ability->execute( array( 'ability_name' => 'secret/hidden-tool' ) );
		$this->assertSame( 404, $result->get_error_data()['status'] );
	}

	/**
	 * Verifies call-ability blocks non-whitelisted ability.
	 *
	 * @return void
	 */
	public function test_call_ability_blocks_non_whitelisted() {
		$this->register_test_ability(
			'secret/hidden-tool',
			'other-category',
			function () {
				return blu_prepare_ability_response( 200, 'hidden' );
			}
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/call-ability' );
		$result  = $ability->execute( array( 'ability_name' => 'secret/hidden-tool' ) );
		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 404 ), $result->get_error_data() );
	}

	/**
	 * Verifies call-ability propagates the HTTP status from WP_Error::error_data['status']
	 * rather than the (always-string) error code, so authorization/validation errors aren't
	 * masked as 500s.
	 *
	 * @return void
	 */
	public function test_call_ability_propagates_wp_error_status_from_error_data() {
		$this->register_test_ability(
			'blu/test-rest-error',
			'blu-mcp',
			function () {
				return new \WP_Error(
					'rest_invalid_param',
					'Bad input value',
					array( 'status' => 400 )
				);
			}
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/call-ability' );
		$result  = $ability->execute(
			array(
				'ability_name' => 'blu-test-rest-error',
				'parameters'   => array(),
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 400 ), $result->get_error_data() );
		$this->assertSame( 'Bad input value', $result->get_error_message() );
	}

	/**
	 * Verifies call-ability falls back to HTTP 500 when neither error_data['status']
	 * nor get_error_code() yield a valid HTTP status, AND that the original message is
	 * redacted (replaced with a generic string) so internal details — exception traces,
	 * SQL fragments, file paths the ability author may have put in the WP_Error — never
	 * reach the LLM.
	 *
	 * @return void
	 */
	public function test_call_ability_falls_back_to_500_for_string_error_code() {
		$this->register_test_ability(
			'blu/test-string-error',
			'blu-mcp',
			function () {
				return new \WP_Error( 'something_failed', '/var/www/secret.php line 42: connection refused to db' );
			}
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/call-ability' );
		$result  = $ability->execute(
			array(
				'ability_name' => 'blu-test-string-error',
				'parameters'   => array(),
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 500 ), $result->get_error_data() );
		$this->assertSame( 'Ability execution failed.', $result->get_error_message() );
		$this->assertStringNotContainsString( '/var/www', $result->get_error_message() );
		$this->assertStringNotContainsString( 'connection refused', $result->get_error_message() );
	}

	/**
	 * Verifies call-ability redacts explicit 5xx WP_Error messages too — not only the
	 * fallback path, since ability authors may set status=500 with sensitive content.
	 *
	 * @return void
	 */
	public function test_call_ability_redacts_explicit_5xx_messages() {
		$this->register_test_ability(
			'blu/test-503-error',
			'blu-mcp',
			function () {
				return new \WP_Error(
					'upstream_failed',
					'Upstream MySQL query "SELECT secrets FROM wp_credentials" failed: gone away',
					array( 'status' => 503 )
				);
			}
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/call-ability' );
		$result  = $ability->execute(
			array(
				'ability_name' => 'blu-test-503-error',
				'parameters'   => array(),
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 503 ), $result->get_error_data() );
		$this->assertSame( 'Ability execution failed.', $result->get_error_message() );
		$this->assertStringNotContainsString( 'wp_credentials', $result->get_error_message() );
	}

	/**
	 * Verifies call-ability does NOT redact 4xx messages — those are caller-facing
	 * validation/permission feedback the LLM needs in order to self-correct.
	 *
	 * @return void
	 */
	public function test_call_ability_preserves_4xx_messages() {
		$this->register_test_ability(
			'blu/test-403-error',
			'blu-mcp',
			function () {
				return new \WP_Error(
					'forbidden',
					'You lack the required capability for this action.',
					array( 'status' => 403 )
				);
			}
		);
		$this->register_gateway();

		$ability = blu_get_ability( 'blu/call-ability' );
		$result  = $ability->execute(
			array(
				'ability_name' => 'blu-test-403-error',
				'parameters'   => array(),
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( array( 'status' => 403 ), $result->get_error_data() );
		$this->assertSame( 'You lack the required capability for this action.', $result->get_error_message() );
	}

	/**
	 * Verifies the whitelist guard ignores empty / non-string namespace entries — preventing
	 * a malicious filter from passing "" and matching every ability via str_starts_with.
	 *
	 * @return void
	 */
	public function test_allowed_namespaces_filter_ignores_empty_string() {
		$this->register_test_ability(
			'evil/secret-tool',
			'other-category',
			function () {
				return blu_prepare_ability_response( 200, 'secret' );
			}
		);
		$this->register_gateway();

		$filter = function () {
			return array( '', 'blu/', 'woocommerce/' );
		};
		add_filter( 'blu_mcp_allowed_namespaces', $filter );

		$ability = blu_get_ability( 'blu/list-abilities' );
		$result  = $ability->execute( array() );
		$names   = array_column( $result['message'], 'name' );

		$this->assertNotContains( 'evil-secret-tool', $names );

		remove_filter( 'blu_mcp_allowed_namespaces', $filter );
	}

	/**
	 * Verifies blu_mcp_use_gateway filter defaults to true.
	 *
	 * @return void
	 */
	public function test_gateway_filter_defaults_to_true() {
		$this->assertTrue( apply_filters( 'blu_mcp_use_gateway', true ) );
	}

	/**
	 * Verifies blu_mcp_use_gateway filter can be set to false.
	 *
	 * @return void
	 */
	public function test_gateway_filter_can_be_disabled() {
		add_filter( 'blu_mcp_use_gateway', '__return_false' );
		$this->assertFalse( apply_filters( 'blu_mcp_use_gateway', true ) );
		remove_filter( 'blu_mcp_use_gateway', '__return_false' );
	}
}
