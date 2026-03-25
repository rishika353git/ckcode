<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Skill;
use Illuminate\Support\Facades\DB;


class SkillController extends Controller
{
    public function index()
    {
        $skills = Skill::get();
        return view('skills.index', compact('skills'));

    }
    public function create(Request $request)
    {
        $heading = "Create New Skill";
        $btntext = "Create";
        $actionurl = route('skills.store');
        return view('skills.store', compact('heading', 'btntext', 'actionurl'));
    }
public function store(Request $request)
{
    $request->validate([
        'name' => 'required',
    ]);

    // Check for duplicate Skill
    $exists = Skill::where('name', $request->name)->first();
    if ($exists) {
        return back()->with('error', 'A Skill with this name already exists.');
    }

    $data = [
        'name' => $request->name,
    ];

    DB::beginTransaction();
    try {
        $Skill = Skill::create($data);
        DB::commit();
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Internal Server Error: ' . $e->getMessage());
    }

    return redirect()->route('skills')->with('success', 'Skill Added Successfully');
}


    public function edit($id){
        $Skill = Skill::findOrFail($id);
        $heading = "Update Skill";
        $btntext = "Update";
        $actionurl = route('skills.update');
        return view('skills.store', compact('heading', 'btntext', 'actionurl','Skill'));
    }

    public function update(Request $request,) {
        $id = $request->input('id');
        $validatedData = $request->validate([
            'name' => 'required',
        ]);
        $Skill = Skill::findOrFail($id);
        $Skill->name = $validatedData['name'];
        $Skill->save();
        return redirect()->route('skills')->with('success', 'Skill Updated Successfully');

    }

    public function disable($id)
    {

        // Your deletion logic here
        $skills = Skill::findOrFail($id);
            $skills->status = '0';
            $skills->save();

            if($skills){
                return redirect()->route('skills')->with('delete', 'Skill Disabled Successfully');
            }else{
                return redirect()->route('skills')->with('info', 'Internal Serve Error');
            }
        // Additional deletion logic if needed

        // Redirect or return response
    }
    public function enable($id)
    {

        // Your deletion logic here
        $skills = Skill::findOrFail($id);
            $skills->status = '1';
            $skills->save();

            if($skills){
                return redirect()->route('skills')->with('success', 'Skill Enable Successfully');
            }else{
                return redirect()->route('skills')->with('info', 'Internal Serve Error');
            }
        // Additional deletion logic if needed

        // Redirect or return response
    }
}
