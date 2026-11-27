<?php

namespace tests\feature\admin\storage;

use app\domain\storage\StorageServiceInterface;
use tests\feature\FeatureTestCase;
use tests\feature\support\CI3State;

/**
 * Feature tests for complete multipart upload endpoint.
 */
class CompleteMultipartFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('admin/storage/multipart/concluir', [
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
			'parts' => [['PartNumber' => 1, 'ETag' => '"etag1"']],
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot complete multipart upload and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_complete_multipart(): void
	{
		$response = $this->actingAsStudent()->post('admin/storage/multipart/concluir', [
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
			'parts' => [['PartNumber' => 1, 'ETag' => '"etag1"']],
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can complete multipart upload successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_complete_multipart_successfully(): void
	{
		$parts = [
			['PartNumber' => 1, 'ETag' => '"etag1"'],
			['PartNumber' => 2, 'ETag' => '"etag2"'],
		];

		$mockStorage = $this->createMock(StorageServiceInterface::class);
		$mockStorage->expects($this->once())
			->method('complete_multipart')
			->with('upload-123456', 'courses/videos/video-123.mp4', $parts)
			->willReturn([
				'location' => 'https://test-bucket.s3.amazonaws.com/courses/videos/video-123.mp4',
				'key' => 'courses/videos/video-123.mp4',
				'bucket' => 'test-bucket',
			]);

		CI3State::$mocks['library']['storage_library'] = $mockStorage;

		$response = $this->actingAsAdmin()->post('admin/storage/multipart/concluir', [
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
			'parts' => $parts,
		]);

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
			'location' => 'https://test-bucket.s3.amazonaws.com/courses/videos/video-123.mp4',
			'key' => 'courses/videos/video-123.mp4',
			'bucket' => 'test-bucket',
		]);
	}
}
