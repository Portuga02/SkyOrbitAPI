<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $query = Patient::with(['dependents', 'medications'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('cpf', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'cpf' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'insurance' => ['nullable', 'string', 'max:255'],
            'takes_medication' => ['nullable', 'boolean'],
            'medication_details' => ['nullable', 'string'],
            'dependents' => ['nullable', 'array'],
            'dependents.*.name' => ['required_with:dependents', 'string', 'max:255'],
            'dependents.*.relationship' => ['nullable', 'string', 'max:100'],
            'dependents.*.birth_date' => ['nullable', 'date'],
            'dependents.*.cpf' => ['nullable', 'string', 'max:20'],
        ]);

        $patient = DB::transaction(function () use ($request, $data) {
            $patient = Patient::create([
                'user_id' => $request->user()->id,
                'name' => $data['name'],
                'birth_date' => $data['birth_date'] ?? null,
                'cpf' => $data['cpf'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'insurance' => $data['insurance'] ?? null,
                'takes_medication' => (bool) ($data['takes_medication'] ?? false),
                'medication_details' => $data['medication_details'] ?? null,
            ]);

            if (! empty($data['dependents'])) {
                $patient->dependents()->createMany($data['dependents']);
            }

            return $patient->load(['dependents', 'medications']);
        });

        return response()->json($patient, 201);
    }

    public function show(Request $request, Patient $patient)
    {
        abort_if($patient->user_id !== $request->user()->id, 403);

        return response()->json($patient->load(['dependents', 'medications']));
    }

    public function update(Request $request, Patient $patient)
    {
        abort_if($patient->user_id !== $request->user()->id, 403);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'cpf' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'insurance' => ['nullable', 'string', 'max:255'],
            'takes_medication' => ['nullable', 'boolean'],
            'medication_details' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
        ]);

        $patient->update($data);

        return response()->json($patient->load(['dependents', 'medications']));
    }

    public function destroy(Request $request, Patient $patient)
    {
        abort_if($patient->user_id !== $request->user()->id, 403);

        $patient->delete();

        return response()->json(['message' => 'Paciente removido.']);
    }
}