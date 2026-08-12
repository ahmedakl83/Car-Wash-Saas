<?php

namespace App\Http\Controllers;

use App\Models\WashCenter;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Hash;

class WashCenterController extends Controller
{
    public function index(Request $request)
    {
        // For Super Admin
        if ($request->user()->role !== 'super_admin') {
            abort(403, 'غير مصرح');
        }

        $washCenters = WashCenter::with(['users' => function($q) {
            $q->where('role', 'manager');
        }])->get();

        return Inertia::render('WashCenters/Index', [
            'washCenters' => $washCenters
        ]);
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'super_admin') {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string',
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
            'manager_name' => 'required|string',
            'manager_phone' => 'required|string|unique:users,phone',
            'manager_password' => 'required|string|min:6'
        ]);

        // Create Wash Center
        $washCenter = WashCenter::create([
            'name' => $request->name,
            'address' => $request->address,
            'phone' => $request->phone,
        ]);

        // Create Manager for this center
        User::create([
            'name' => $request->manager_name,
            'phone' => $request->manager_phone,
            'password' => Hash::make($request->manager_password),
            'role' => 'manager',
            'wash_center_id' => $washCenter->id
        ]);

        return redirect()->back()->with('success', 'تم إنشاء المغسلة وإضافة المدير بنجاح');
    }
    public function update(Request $request, WashCenter $washCenter)
    {
        if ($request->user()->role !== 'super_admin') {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string',
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
            'manager_name' => 'required|string',
            'manager_phone' => 'required|string|unique:users,phone,' . $washCenter->users()->where('role', 'manager')->first()?->id,
            'manager_password' => 'nullable|string|min:6'
        ]);

        $washCenter->update([
            'name' => $request->name,
            'address' => $request->address,
            'phone' => $request->phone,
        ]);

        $manager = $washCenter->users()->where('role', 'manager')->first();
        if ($manager) {
            $manager->update([
                'name' => $request->manager_name,
                'phone' => $request->manager_phone,
            ]);
            if ($request->filled('manager_password')) {
                $manager->update(['password' => Hash::make($request->manager_password)]);
            }
        }

        return redirect()->back()->with('success', 'تم تحديث بيانات المغسلة بنجاح');
    }

    public function destroy(Request $request, WashCenter $washCenter)
    {
        if ($request->user()->role !== 'super_admin') {
            abort(403);
        }

        // Delete associated users (managers, employees) before deleting the center
        // Depending on DB constraints, this might be cascaded. If not:
        $washCenter->users()->delete();
        $washCenter->delete();

        return redirect()->back()->with('success', 'تم حذف المغسلة بنجاح');
    }
}
