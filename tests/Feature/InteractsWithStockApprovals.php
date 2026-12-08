<?php

namespace Tests\Feature;

use App\Models\PengajuanStok;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

trait InteractsWithStockApprovals
{
    private array $stockReviewers = [];
    private bool $fakeStockPhotoStorage = false;

    private function stockPhoto(): UploadedFile
    {
        if (!$this->fakeStockPhotoStorage) {
            Storage::fake('local');
            $this->fakeStockPhotoStorage = true;
        }

        return UploadedFile::fake()->image('bukti.png', 40, 40);
    }

    private function postStockAndApprove(string $uri, array $parameters): TestResponse
    {
        $staff = auth()->user();
        $response = $this->post($uri, [...$parameters, 'foto' => $this->stockPhoto()]);
        if (session()->has('errors')) {
            return $response;
        }

        $submission = PengajuanStok::latest('id')->firstOrFail();
        $role = $submission->langsungKePimpinan() ? 'leadership' : 'warehouse_head';
        $reviewer = $this->stockReviewers[$role] ??= User::create([
            'nama' => 'Pemeriksa Uji', 'username' => $role.'.stok.test', 'password' => 'password',
            'role' => $role, 'is_active' => true,
        ]);
        $response = $this->actingAs($reviewer)->post(route('stock.approvals.decide', $submission), [
            'keputusan' => 'sahkan', 'foto' => $this->stockPhoto(),
        ]);
        $this->actingAs($staff);

        return $response;
    }
}
