@extends('layouts.app')

@section('title', 'Courses')

@section('content')

    <h1>Courses</h1>

    <a href="{{ route('courses.create') }}">Create Course</a>

    <br><br>

    <div class="form-group">
        <label for="course-search">Search Courses</label>
        <input
            type="search"
            id="course-search"
            placeholder="Search by course name..."
        >
    </div>

    <br>

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Duration</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->description }}</td>
                    <td>{{ $course->duration }}</td>
                    <td>{{ $course->fee }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course->id) }}">View</a>

                        <a href="{{ route('courses.edit', $course->id) }}">Edit</a>

                        <form
                            action="{{ route('courses.destroy', $course->id) }}"
                            method="POST"
                            style="display:inline"
                            onsubmit="return confirm('Are you sure you want to delete this record?')"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');
        const searchUrl = @json(route('courses.search'));
        const csrfToken = @json(csrf_token());

        let searchTimeout;
        let courseController = null;

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (char) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[char];
            });
        }

        function buildTableRow(course) {
            return `
                <tr>
                    <td>${escapeHtml(course.id)}</td>
                    <td>${escapeHtml(course.name)}</td>
                    <td>${escapeHtml(course.description)}</td>
                    <td>${escapeHtml(course.duration)}</td>
                    <td>Rs. ${Number(course.fee).toFixed(2)}</td>
                    <td>${escapeHtml(course.difficulty)}</td>
                    <td>${course.is_active ? 'Yes' : 'No'}</td>
                    <td>
                        <a href="/courses/${encodeURIComponent(course.id)}">View</a>
                        <a href="/courses/${encodeURIComponent(course.id)}/edit">Edit</a>

                        <form
                            action="/courses/${encodeURIComponent(course.id)}"
                            method="POST"
                            style="display:inline"
                            onsubmit="return confirm('Are you sure you want to delete this record?')"
                        >
                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            `;
        }

        async function searchCourses(search) {
            if (courseController) {
                courseController.abort();
            }

            courseController = new AbortController();

            const params = new URLSearchParams({
                search: search
            });

            try {
                const response = await fetch(`${searchUrl}?${params}`, {
                    headers: {
                        'Accept': 'application/json'
                    },
                    signal: courseController.signal
                });

                if (!response.ok) {
                    throw new Error('Server error: ' + response.status);
                }

                const courses = await response.json();

                courseResults.innerHTML = courses.length
                    ? courses.map(buildTableRow).join('')
                    : '<tr><td colspan="8">No courses found.</td></tr>';

            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Course search failed:', error);
                courseResults.innerHTML =
                    '<tr><td colspan="8">Unable to load courses. Please try again.</td></tr>';
            }
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimeout);

            searchTimeout = setTimeout(() => {
                searchCourses(searchInput.value);
            }, 300);
        });
    </script>

@endsection
