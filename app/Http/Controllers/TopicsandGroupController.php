<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TopicnGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TopicsandGroupController extends Controller
{
    public function index()
    {
        $TopicnGroups = TopicnGroup::get();
        return view('TopicnGroups.index', compact('TopicnGroups'));

    }
    public function create(Request $request)
    {
        $heading = "Create New Topic";
        $btntext = "Create";
        $actionurl = route('TopicnGroups.store');
        return view('TopicnGroups.store', compact('heading', 'btntext', 'actionurl'));
    }
   

public function store(Request $request)
{
    $request->validate([
        'title' => 'required',
        'description' => 'required',
        'image' => 'required|image|mimes:png,jpg,jpeg|max:5120',
    ]);

    // Check if topic already exists
    $existingTopic = TopicnGroup::where('title', $request->title)->first();
    if ($existingTopic) {
        return back()->with('error', 'A topic with this title already exists.');
    }

    $data = [
        'title' => $request->title,
        'description' => $request->description,
    ];

    if ($request->hasFile('image')) {
        // Store file in storage/app/public/uploads/
        $path = $request->file('image')->store('uploads', 'public');
        $data['image'] = $path;
    } else {
        $data['image'] = null;
    }

    DB::beginTransaction();
    try {
        $TopicnGroup = TopicnGroup::create($data);
        DB::commit();
        return redirect()->route('TopicnGroups')->with('success', 'Topic Added Successfully');
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Internal Server Error: ' . $e->getMessage());
    }
}




public function edit($id)
{
    Log::info("Editing Topic ID: $id");
    $TopicnGroup = TopicnGroup::findOrFail($id);
    $heading = "Update Topic";
    $btntext = "Update";
    $actionurl = route('TopicnGroups.update', $id); // pass ID to route
    return view('TopicnGroups.store', compact('heading', 'btntext', 'actionurl','TopicnGroup'));
}

public function update(Request $request, $id)
{
    Log::info("Updating Topic ID: $id", $request->all());

    $validatedData = $request->validate([
        'title' => 'required',
        'description' => 'required',
        'image' => 'nullable|image|mimes:png,jpg,jpeg|max:5120',
    ]);

    $TopicnGroup = TopicnGroup::findOrFail($id);
    $TopicnGroup->title = $validatedData['title'];
    $TopicnGroup->description = $validatedData['description'];

    if ($request->hasFile('image')) {
        $TopicnGroup->image = $request->file('image')->store('uploads', 'public');
    }

    $TopicnGroup->save();
    return redirect()->route('TopicnGroups')->with('success', 'Topic Updated Successfully');
}



    public function disable($id)
    {

        // Your deletion logic here
        $TopicnGroups = TopicnGroup::findOrFail($id);
            $TopicnGroups->status = '0';
            $TopicnGroups->save();

            if($TopicnGroups){
                return redirect()->route('TopicnGroups')->with('delete', 'Topic Disabled Successfully');
            }else{
                return redirect()->route('TopicnGroups')->with('info', 'Internal Serve Error');
            }
    

        // Redirect or return response
    }
    public function enable($id)
    {

        // Your deletion logic here
        $TopicnGroups = TopicnGroup::findOrFail($id);
            $TopicnGroups->status = '1';
            $TopicnGroups->save();

            if($TopicnGroups){
                return redirect()->route('TopicnGroups')->with('success', 'Topic Enable Successfully');
            }else{
                return redirect()->route('TopicnGroups')->with('info', 'Internal Serve Error');
            }
     

        // Redirect or return response
    }
}
