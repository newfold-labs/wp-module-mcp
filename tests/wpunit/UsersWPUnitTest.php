<?php

namespace BLU;

use BLU\Abilities\Users;

/**
 * Tests for the Users abilities' profile fields and read context.
 *
 * @covers \BLU\Abilities\Users
 */
class UsersWPUnitTest extends \lucatume\WPBrowser\TestCase\WPTestCase {

	/**
	 * Abilities Users registers.
	 *
	 * @var string[]
	 */
	private const ABILITIES = array(
		'blu/users-search',
		'blu/get-user',
		'blu/add-user',
		'blu/update-user',
		'blu/delete-user',
		'blu/get-current-user',
		'blu/update-current-user',
	);

	/**
	 * The user the abilities read and change.
	 *
	 * @var int
	 */
	private $author_id;

	/**
	 * Set up: log in as admin, register the category and the Users abilities, create an author.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		if ( ! function_exists( 'wp_register_ability' ) ) {
			$this->markTestSkipped( 'WP Abilities API is not available.' );
		}

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->author_id = self::factory()->user->create(
			array(
				'role'         => 'author',
				'user_email'   => 'author@example.com',
				'display_name' => 'Old Name',
			)
		);

		$this->ensure_category();
		$this->register_users();
	}

	/**
	 * Tear down: unregister the Users abilities.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		$registry = \WP_Abilities_Registry::get_instance();
		foreach ( self::ABILITIES as $name ) {
			if ( $registry && $registry->is_registered( $name ) ) {
				blu_unregister_ability( $name );
			}
		}
		parent::tear_down();
	}

	/**
	 * Ensure the blu-mcp ability category exists.
	 *
	 * @return void
	 */
	private function ensure_category(): void {
		$registry = \WP_Ability_Categories_Registry::get_instance();
		if ( ! $registry || $registry->is_registered( 'blu-mcp' ) ) {
			return;
		}
		$registry->register(
			'blu-mcp',
			array(
				'label'       => 'Bluehost MCP',
				'description' => 'Bluehost-specific abilities for use with MCP',
			)
		);
	}

	/**
	 * Register the Users abilities via the wp_abilities_api_init hook.
	 *
	 * @return void
	 */
	private function register_users(): void {
		$cb = function () {
			new Users();
		};
		add_action( 'wp_abilities_api_init', $cb, 10 );

		$count_before = did_action( 'wp_abilities_api_init' );
		$registry     = \WP_Abilities_Registry::get_instance();
		if ( $registry && did_action( 'wp_abilities_api_init' ) === $count_before ) {
			do_action( 'wp_abilities_api_init', $registry );
		}
		remove_action( 'wp_abilities_api_init', $cb, 10 );
	}

	/**
	 * Verifies both user updates declare the display name and biography.
	 *
	 * @return void
	 */
	public function test_user_updates_declare_name_and_description() {
		foreach ( array( 'blu/update-user', 'blu/update-current-user' ) as $name ) {
			$properties = blu_get_ability( $name )->get_input_schema()['properties'];

			$this->assertArrayHasKey( 'name', $properties, $name );
			$this->assertArrayHasKey( 'description', $properties, $name );
		}
	}

	/**
	 * Verifies blu/update-user changes a user's display name and biography.
	 *
	 * @return void
	 */
	public function test_update_user_changes_name_and_description() {
		$result = blu_get_ability( 'blu/update-user' )->execute(
			array(
				'id'          => $this->author_id,
				'name'        => 'New Name',
				'description' => 'Writes about SEO.',
			)
		);

		$this->assertSame( 200, $result['statusCode'] );
		$user = get_userdata( $this->author_id );
		$this->assertSame( 'New Name', $user->display_name );
		$this->assertSame( 'Writes about SEO.', $user->description );
	}

	/**
	 * Verifies a user read answers in the edit context by default.
	 *
	 * @return void
	 */
	public function test_get_user_defaults_to_edit_context() {
		$result = blu_get_ability( 'blu/get-user' )->execute( array( 'id' => $this->author_id ) );

		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'author@example.com', $result['message']['email'] );
	}

	/**
	 * Verifies blu/get-user in the view context leaves out the e-mail address, roles and capabilities.
	 *
	 * @return void
	 */
	public function test_get_user_view_context_leaves_out_private_fields() {
		$result = blu_get_ability( 'blu/get-user' )->execute(
			array(
				'id'      => $this->author_id,
				'context' => 'view',
			)
		);

		$this->assertSame( 200, $result['statusCode'] );
		$this->assertSame( 'Old Name', $result['message']['name'] );
		$this->assertArrayNotHasKey( 'email', $result['message'] );
		$this->assertArrayNotHasKey( 'roles', $result['message'] );
		$this->assertArrayNotHasKey( 'capabilities', $result['message'] );
	}

	/**
	 * Verifies blu/users-search in the view context leaves out every user's e-mail address.
	 *
	 * @return void
	 */
	public function test_users_search_view_context_leaves_out_email() {
		$result = blu_get_ability( 'blu/users-search' )->execute( array( 'context' => 'view' ) );

		$this->assertSame( 200, $result['statusCode'] );
		$this->assertNotEmpty( $result['message'] );
		foreach ( $result['message'] as $user ) {
			$this->assertArrayNotHasKey( 'email', $user );
		}
	}

	/**
	 * Verifies a user read refuses a context other than view or edit.
	 *
	 * @return void
	 */
	public function test_get_user_refuses_embed_context() {
		$result = blu_get_ability( 'blu/get-user' )->execute(
			array(
				'id'      => $this->author_id,
				'context' => 'embed',
			)
		);

		$this->assertWPError( $result );
		$this->assertSame( 'ability_invalid_input', $result->get_error_code() );
	}
}
