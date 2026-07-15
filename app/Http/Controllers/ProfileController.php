<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            if ($user->photo) {
                Storage::disk('public')->delete('uploads/users/'.$user->photo);
            }

            $photo = $request->file('photo');
            $filename = uniqid('user_').'.'.$photo->getClientOriginalExtension();
            $photo->storeAs('uploads/users', $filename, 'public');
            $data['photo'] = $filename;
        }

        $user->update($data);

        return back()->with('success', 'Profile updated.');
    }
}
