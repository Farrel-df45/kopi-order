<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function create(): View
    {
        return view('member');
    }

    /** POST /api/member/cek: apakah nomor ini berhak dapat diskon? */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:16']]);

        return response()->json([
            'member' => Member::isActive($data['phone']),
            'percent' => Member::DISCOUNT_PERCENT,
        ]);
    }

    /** POST /api/member: simpan pendaftaran, statusnya menunggu verifikasi admin. */
    public function store(Request $request): JsonResponse
    {
        // Samakan format nomor dulu, supaya cek dobel tidak bisa diakali dengan +62.
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => Member::normalizePhone($request->input('phone'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:50', "regex:/^[\pL\s.'-]+$/u"],
            'phone' => ['bail', 'required', 'string', 'regex:/^08[0-9]{8,11}$/', 'unique:members,phone'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.min' => 'Nama minimal 3 huruf.',
            'name.max' => 'Nama maksimal 50 huruf.',
            'name.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp harus diawali 08 atau +628 dan berisi 10–13 angka.',
            'phone.unique' => 'Nomor ini sudah terdaftar. Tunggu kabar dari panitia.',
        ]);

        // status sengaja diisi di server, bukan dari isian pendaftar
        Member::create([
            'name' => trim($data['name']),
            'phone' => $data['phone'],
            'status' => 'menunggu',
        ]);

        return response()->json([
            'message' => 'Pendaftaran terkirim. Panitia akan memverifikasi dan menghubungimu lewat WhatsApp.',
        ], 201);
    }
}