@extends('layouts.main')
@section('main-section')
    <section class="content">
        <div class="container-fluid">
            @if (Session::has('success'))
                <script>
                    swal("success", "{{ Session::get('success') }}", "success", {
                        button: true,
                        button: "OK",
                        //timer: 3000,
                        dangerMode: true,
                    });
                </script>
            @elseif (Session::has('delete'))
                <script>
                    swal("success", "{{ Session::get('delete') }}", "success", {
                        button: true,
                        button: "OK",
                        //timer: 3000,
                        dangerMode: true,
                    });
                </script>
                @elseif(Session::has('error'))
                <script>
                    swal("error", "{{ Session::get('error') }}", "info", {
                        button: true,
                        button: "OK",
                        //timer: 3000,
                        dangerMode: true,
                    });
                </script>
            @endif

            <div class="row">
                <div class="col-md-12">
                    <div class="card card-primary">
                        <div class="card-header">
                         <div class="card-header d-flex align-items-center justify-content-between">
    <h3 class="card-title mb-0">{{ $heading }}</h3>
</div>

                        </div>
                        <form action="{{ $actionurl }}" method="post" enctype="multipart/form-data">
                            @csrf
                            @isset($Group)
                                <input type="hidden" name="id" value="{{ $Group->id }}">
                            @endisset
                            <div class="card-body"> 
                                {{-- 👈 This is the main card-body. All form groups go here. --}}
                                
                                {{-- Group Name Field --}}
                                <div class="form-group">
                                    <label for="name">Group Name</label>
                                    <input type="text" class="form-control" id="name" placeholder="Enter Group Name"
                                        name="name" value="{{ isset($Group) ? $Group->name : old('name') }}">
                                    @error('name')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                {{-- joinedMembers Field --}}
                                <div class="form-group">
                                    <label for="joinedMembers">joinedMembers</label>
                                    <input type="text" class="form-control" id="joinedMembers" placeholder="Enter joinedMembers id "
                                        name="joinedMembers" value="{{ isset($Group) ? $Group->joinedMembers : old('joinedMembers') }}">
                                    @error('joinedMembers')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Logo Field --}}
                                <div class="form-group">
                                    <label for="logo">logo</label>
                                    <input type="file" class="form-control" id="logo" name="logo">
                                    @error('logo')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Description Field --}}
                                <div class="form-group">
                                    <label for="description">description</label>
                                    <input type="text" class="form-control" id="description" placeholder="Enter description "
                                        name="description" value="{{ isset($Group) ? $Group->description : old('description') }}">
                                    @error('description')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>
                                {{-- No closing div for card-body needed here, as it's closed below --}}

                            </div> 
                            {{-- 👆 End of the main card-body --}}
                               
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">{{ $btntext }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection