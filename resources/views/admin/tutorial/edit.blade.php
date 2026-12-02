@extends('admin.layout.main')
@section('title', 'Edit Tutorial')
@section('style')
<style>
    /* Custom spinner for Bootstrap 3 */
.spinner-custom {
    display: inline-block !important;
    width: 16px;
    height: 16px;
    vertical-align: middle;
    border: 2px solid #ffffff;
    border-right-color: transparent;
    border-radius: 50%;
    animation: spinner-rotate 0.75s linear infinite;
    margin-right: 8px;
}

.spinner-custom-sm {
    width: 14px;
    height: 14px;
    border-width: 2px;
}

@keyframes spinner-rotate {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

#submitBtn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.btn-text {
    display: inline;
}

.btn-loading {
    display: none;
}

.btn-loading.show {
    display: inline-block !important;
}

.btn-text.hide {
    display: none !important;
}
</style>

@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Edit Tutorial</h4>
            </div>

            <div class="card-body">
                <form action="{{ route('admin.tutorials.update', encrypt($tutorial->id)) }}"
                      method="POST"
                      enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <!-- Category -->
                    <div class="form-group mb-3 mt-3">
                        <label for="category">Category</label>
                        <input type="text" class="form-control" id="category" name="category"
                            placeholder="e.g. Getting Started, Marketing, Advanced"
                            value="{{ old('category', $tutorial->category ?? '') }}">
                        <small class="text-muted">Category for this tutorial (e.g. Getting Started, Marketing)</small>
                        @error('category')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Title -->
                    <div class="form-group mb-3">
                        <label>Title <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control"
                               name="title"
                               placeholder="Enter Title"
                               value="{{ old('title', $tutorial->title) }}"
                               required>

                        @error('title')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Title Description -->
                    <div class="form-group mb-3">
                        <label>Title Description</label>

                        <textarea class="form-control"
                                  name="title_description"
                                  rows="3"
                                  placeholder="Enter a brief description for this tutorial...">{{ old('title_description', $tutorial->title_description) }}</textarea>

                        <small class="text-muted">
                            Optional: Add a short description about this tutorial (max 1000 characters).
                        </small>

                        @error('title_description')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Video Type -->
                    <div class="form-group mb-3">
                        <label class="d-block">Video Type <span class="text-danger">*</span></label>

                       <div class="form-check form-check-inline">
                            <input class="form-check-input"
                                type="radio"
                                id="video_upload"
                                name="video_type"
                                value="upload"
                                {{ old('video_type', $tutorial->video ? 'upload' : 'link') == 'upload' ? 'checked' : '' }}>

                            <label class="form-check-label" for="video_upload">
                                Upload Video
                            </label>
                        </div>

                        <div class="form-check form-check-inline">
                            <input class="form-check-input"
                                type="radio"
                                id="video_link"
                                name="video_type"
                                value="link"
                                {{ old('video_type', $tutorial->video ? 'upload' : 'link') == 'link' ? 'checked' : '' }}>

                            <label class="form-check-label" for="video_link">
                                Video Link
                            </label>
                        </div>

                    </div>

                    <!-- Link -->
                    <div class="form-group mb-3" id="linkDiv">
                        <label>Video Link</label>

                        <input type="url"
                               class="form-control"
                               id="link"
                               name="link"
                               value="{{ old('link', $tutorial->link) }}"
                               placeholder="https://example.com/video">

                        @error('link')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- ========================================== -->
                    <!-- ORDER CHANGED: Upload First, Duration Second -->
                    <!-- ========================================== -->

                    <!-- Upload Video (First) -->
                    <div class="form-group mb-3 d-none" id="uploadDiv">
                        <label>Upload Video</label>

                        <input type="file"
                               class="form-control"
                               id="video"
                               name="video"
                               accept="video/*">

                        @if($tutorial->video)
                            <small class="d-block mt-2">
                                Current File:
                                {{ basename($tutorial->video) }}
                            </small>
                        @endif

                        @error('video')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group mb-3 d-none" id="videoPreviewDiv">
                        <label>Video Preview</label>
                        <div style="position: relative; max-width: 400px; border: 1px solid #ddd; border-radius: 8px; padding: 10px; background: #f8f9fa;">
                            <video id="videoPreview" controls style="width: 100%; max-height: 300px; border-radius: 4px;">
                                <source id="videoSource" src="">
                                Your browser does not support the video tag.
                            </video>
                            <button type="button" id="removeVideoBtn" class="btn btn-danger btn-sm" style="position: absolute; top: 5px; right: 5px; border-radius: 50%; padding: 4px 10px;">
                                <i class="ti-close"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Video Duration (Second) -->
                    <div class="form-group mb-3">
                        <label for="video_duration">Video Duration</label>
                        <input type="text" class="form-control" id="video_duration" name="video_duration"
                               placeholder="e.g. 2:48" value="{{ old('video_duration', $tutorial->video_duration ?? '') }}">
                        <small class="text-muted" id="durationHelp">
                            @if($tutorial->video)
                                Auto-calculated from uploaded video
                            @else
                                📝 Enter manually for video links (e.g. 2:48)
                            @endif
                        </small>
                        @error('video_duration')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Sort -->
                    <div class="form-group mb-3">
                        <label>Sort Order</label>

                        <input type="number"
                               class="form-control"
                               name="sort"
                               value="{{ old('sort', $tutorial->sort) }}">

                        @error('sort')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-success" id="submitBtn">
                        <span class="btn-text">Update</span>
                        <span class="btn-loading" style="display:none;">
                            <span class="spinner-custom spinner-custom-sm" role="status" aria-hidden="true"></span> Updating...
                        </span>
                    </button>
                    <button type="button" class="btn btn-default" onclick="window.history.back();">Cancel</button>

                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const linkRadio = document.getElementById('video_link');
    const uploadRadio = document.getElementById('video_upload');

    const linkDiv = document.getElementById('linkDiv');
    const uploadDiv = document.getElementById('uploadDiv');

    const linkInput = document.getElementById('link');
    const videoInput = document.getElementById('video');
    const durationInput = document.getElementById('video_duration');
    const durationHelp = document.getElementById('durationHelp');

    // Video Preview Elements
    const videoPreviewDiv = document.getElementById('videoPreviewDiv');
    const videoPreview = document.getElementById('videoPreview');
    const videoSource = document.getElementById('videoSource');
    const removeVideoBtn = document.getElementById('removeVideoBtn');

    // Show current video if exists
    @if($tutorial->video)
        // Public path
        var currentVideoPath = "{{ url($tutorial->video) }}";
        videoSource.src = currentVideoPath;
        videoPreview.load();
        videoPreviewDiv.classList.remove('d-none');
        videoPreviewDiv.style.display = 'block';
    @endif

    function toggleFields() {
        if (uploadRadio.checked) {
            uploadDiv.classList.remove('d-none');
            linkDiv.classList.add('d-none');
            linkInput.required = false;
            durationInput.readOnly = true;
            durationInput.placeholder = 'Auto-calculated';
            durationHelp.textContent = 'Duration will be auto-calculated from uploaded video';

            // Show preview if file selected
            if (videoInput.files.length > 0) {
                videoPreviewDiv.classList.remove('d-none');
                videoPreviewDiv.style.display = 'block';
            }
        } else {
            linkDiv.classList.remove('d-none');
            uploadDiv.classList.add('d-none');
            linkInput.required = true;
            durationInput.readOnly = false;
            durationInput.placeholder = 'e.g. 2:48';
            durationHelp.textContent = 'Enter duration manually for video link';

            // Hide preview
            videoPreviewDiv.classList.add('d-none');
            videoPreviewDiv.style.display = 'none';
        }
    }

    toggleFields();

    linkRadio.addEventListener('change', toggleFields);
    uploadRadio.addEventListener('change', toggleFields);

    // Video Preview on file select
    videoInput.addEventListener('change', function(e) {
        const file = this.files[0];
        if (file) {
            const url = URL.createObjectURL(file);
            videoSource.src = url;
            videoPreview.load();
            videoPreviewDiv.classList.remove('d-none');
            videoPreviewDiv.style.display = 'block';
        } else {
            videoPreviewDiv.classList.add('d-none');
            videoPreviewDiv.style.display = 'none';
        }
    });

    // Auto calculate duration
    videoPreview.addEventListener('loadedmetadata', function() {
        if (uploadRadio.checked) {
            const duration = this.duration;
            const minutes = Math.floor(duration / 60);
            const seconds = Math.floor(duration % 60);
            const formattedDuration = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
            durationInput.value = formattedDuration;
        }
    });

    // Remove video
    removeVideoBtn.addEventListener('click', function() {
        videoInput.value = '';
        videoSource.src = '';
        videoPreview.load();
        videoPreviewDiv.classList.add('d-none');
        videoPreviewDiv.style.display = 'none';
        durationInput.value = '';
    });

    document.querySelector('form').addEventListener('submit', function() {
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.querySelector('.btn-text').classList.add('hide');
            submitBtn.querySelector('.btn-loading').classList.add('show');
        }
    });

});
</script>

@endsection