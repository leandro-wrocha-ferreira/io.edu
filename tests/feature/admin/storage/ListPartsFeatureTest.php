<?php

namespace tests\feature\admin\storage;

use app\domain\storage\StorageServiceInterface;
use tests\feature\FeatureTestCase;
use tests\feature\support\CI3State;

/**
 * Feature tests for list multipart upload parts endpoint.
 */
class ListPartsFeatureTest extends FeatureTestCase
{
	/**
	 * Test that guest is redirected to login.
	 *
	 * @return void
	 */
	public function test_guest_is_redirected_to_login(): void
	{
		$response = $this->post('admin/storage/multipart/listar-partes', [
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
		]);

		$response->assertRedirect('entrar');
	}

	/**
	 * Test that student cannot list multipart parts and receives 403.
	 *
	 * @return void
	 */
	public function test_student_cannot_list_parts(): void
	{
		$response = $this->actingAsStudent()->post('admin/storage/multipart/listar-partes', [
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
		]);

		$response->assertStatus(403);
	}

	/**
	 * Test that admin can list multipart parts successfully.
	 *
	 * @return void
	 */
	public function test_admin_can_list_parts_successfully(): void
	{
		$mockStorage = $this->createMock(StorageServiceInterface::class);
		$mockStorage->expects($this->once())
			->method('list_parts')
			->with('upload-123456', 'courses/videos/video-123.mp4')
			->willReturn([
				['PartNumber' => 1, 'ETag' => '"etag1"'],
				['PartNumber' => 2, 'ETag' => '"etag2"'],
			]);

		CI3State::$mocks['library']['storage_library'] = $mockStorage;

		$response = $this->actingAsAdmin()->post('admin/storage/multipart/listar-partes', [
			'upload_id' => 'upload-123456',
			'key' => 'courses/videos/video-123.mp4',
		]);

		$response->assertStatus(200);
		$response->assertJson([
			'success' => true,
			'parts' => [
				['PartNumber' => 1, 'ETag' => '"etag1"'],
				['PartNumber' => 2, 'ETag' => '"etag2"'],
			],
		]);
	}
}
