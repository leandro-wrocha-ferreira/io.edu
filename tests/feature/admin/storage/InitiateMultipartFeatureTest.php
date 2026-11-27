<?php

namespace tests\feature\admin\storage;

use app\domain\storage\StorageServiceInterface;
use tests\feature\FeatureTestCase;
use tests\feature\support\CI3State;

/**
 * Feature tests for initiate multipart upload endpoint.
 */
class InitiateMultipartFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('admin/storage/multipart/iniciar', [
			'filename' => 'video.mp4',
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot initiate multipart upload and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_initiate_multipart_upload(): void
	{
		$response = $this->actingAsStudent()->post('admin/storage/multipart/iniciar', [
			'filename' => 'video.mp4',
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can initiate multipart upload successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_initiate_multipart_upload_successfully(): void
	{
		$mockStorage = $this->createMock(StorageServiceInterface::class);
		$mockStorage->expects($this->once())
			->method('initiate_multipart')
			->with('video.mp4', 'video/mp4', 'courses/videos')
			->willReturn([
				'upload_id' => 'upload-123456',
				'key' => 'courses/videos/video-123.mp4',
				'bucket' => 'test-bucket',
			]);

		CI3State::$mocks['library']['storage_library'] = $mockStorage;

		$response = $this->actingAsAdmin()->post('admin/storage/multipart/iniciar', [
			'filename' => 'video.mp4',
			'content_type' => 'video/mp4',
			'folder' => 'courses/videos',
		]);

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
			'bucket' => 'test-bucket',
		]);
	}
}
