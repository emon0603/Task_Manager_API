<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Task;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    // INSERT TASK
   public function store(Request $request)
{
    $request->validate([
        'title'       => 'required|string|max:255',
        'description' => 'required|string',
    ]);

    $task = Task::create([
        'user_id'     => auth()->id(), // 🔐 auto
        'title'       => $request->title,
        'description' => $request->description,
        'status'      => 'new',
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Task created successfully',
        'data' => $task
    ]);
}

   

    // LIST TASK
    public function list(Request $request)
    {
         $tasks = Task::where('user_id', auth()->id())->get();
    
         return response()->json([
              'success' => true,
              'data' => $tasks
         ]);
    }


    // UPDATE STATUS
    public function updateStatus(Request $request)
{
    $request->validate([
        'task_id' => 'required|exists:tasks,id',
        'status'  => ['required', Rule::in(['new','progress','complete','cancel'])]
    ]);

    $task = Task::where('id', $request->task_id)
                ->where('user_id', auth()->id())
                ->firstOrFail();

    $task->status = $request->status;
    $task->save();

    return response()->json([
        'success' => true,
        'message' => 'Task status updated successfully',
        'data' => $task
    ]);
}





    // DELETE TASK
public function delete(Request $request)
{
    $request->validate([
        'task_id' => 'required|exists:tasks,id',
    ]);

    $task = Task::where('id', $request->task_id)
                ->where('user_id', auth()->id())
                ->firstOrFail();

    $task->delete();

    return response()->json([
        'success' => true,
        'message' => 'Task deleted successfully',
    ]);
}



}
