<?php

namespace tests\feature\admin\storage;

use app\domain\storage\StorageServiceInterface;
use tests\feature\FeatureTestCase;
use tests\feature\support\CI3State;

/**
 * Feature tests for sign multipart upload part endpoint.
 */
class SignPartFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('admin/storage/multipart/assinar-parte', [
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
			'part_number' => 1,
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot sign multipart part and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_sign_part(): void
	{
		$response = $this->actingAsStudent()->post('admin/storage/multipart/assinar-parte', [
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
			'part_number' => 1,
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can sign multipart part successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_sign_part_successfully(): void
	{
		$mockStorage = $this->createMock(StorageServiceInterface::class);
		$mockStorage->expects($this->once())
			->method('sign_part')
			->with('upload-123456', 'courses/videos/video-123.mp4', 1)
			->willReturn('https://s3.amazonaws.com/test-bucket/presigned-part-1');

		CI3State::$mocks['library']['storage_library'] = $mockStorage;

		$response = $this->actingAsAdmin()->post('admin/storage/multipart/assinar-parte', [
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
			'part_number' => 1,
		]);

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
			'url' => 'https://s3.amazonaws.com/test-bucket/presigned-part-1',
		]);
	}
}
