@extends('layouts.app')

@section('title', 'Students')

@section('content')
    <h1>Students</h1>

    <a href="{{ route('students.create') }}">Create Student</a>

    <br><br>

    <label for="student-search">Search Students</label>
    <input
        type="text"
        id="student-search"
        placeholder="Search by student name"
    >

    <br><br>

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="student-results">
            <tr>
                <td colspan="5">Loading students...</td>
            </tr>
        </tbody>
    </table>

    <br>

    <button type="button" id="previous-page" disabled>Previous</button>
    <span id="page-info">Page 1 of 1</span>
    <button type="button" id="next-page" disabled>Next</button>

    <script>
        const dataUrl = @json(route('students.data'));
        const showUrl = @json(route('students.show', ['student' => '__ID__']));
        const editUrl = @json(route('students.edit', ['student' => '__ID__']));
        const deleteUrl = @json(route('students.destroy', ['student' => '__ID__']));
        const csrfToken = @json(csrf_token());

        const searchInput = document.getElementById('student-search');
        const resultsBody = document.getElementById('student-results');
        const previousButton = document.getElementById('previous-page');
        const nextButton = document.getElementById('next-page');
        const pageInfo = document.getElementById('page-info');

        let currentPage = 1;
        let lastPage = 1;
        let debounceTimer;
        let controller;

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (character) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[character];
            });
        }

        function renderStudents(students) {
            if (students.length === 0) {
                resultsBody.innerHTML =
                    '<tr><td colspan="5">No students found.</td></tr>';
                return;
            }

            resultsBody.innerHTML = students.map(function (student) {
                const id = encodeURIComponent(student.id);

                return `
                    <tr>
                        <td>${escapeHtml(student.id)}</td>
                        <td>${escapeHtml(student.name)}</td>
                        <td>${escapeHtml(student.email)}</td>
                        <td>${escapeHtml(student.phone)}</td>
                        <td>
                            <a href="${showUrl.replace('__ID__', id)}">View</a>
                            <a href="${editUrl.replace('__ID__', id)}">Edit</a>
                            <form
                                action="${deleteUrl.replace('__ID__', id)}"
                                method="POST"
                                style="display:inline"
                                onsubmit="return confirm('Are you sure you want to delete this student?')"
                            >
                                <input type="hidden" name="_token" value="${csrfToken}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        async function loadStudents(page = 1) {
            if (controller) {
                controller.abort();
            }

            controller = new AbortController();

            resultsBody.innerHTML =
                '<tr><td colspan="5">Loading students...</td></tr>';

            const params = new URLSearchParams({
                search: searchInput.value,
                page: page
            });

            try {
                const response = await fetch(`${dataUrl}?${params.toString()}`, {
                    headers: {
                        'Accept': 'application/json'
                    },
                    signal: controller.signal
                });

                if (!response.ok) {
                    throw new Error('Unable to load students.');
                }

                const data = await response.json();

                currentPage = data.current_page;
                lastPage = data.last_page;

                renderStudents(data.students);

                pageInfo.textContent = `Page ${currentPage} of ${lastPage}`;
                previousButton.disabled = currentPage <= 1;
                nextButton.disabled = currentPage >= lastPage;

            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                resultsBody.innerHTML =
                    '<tr><td colspan="5">Error loading students. Please try again.</td></tr>';
                console.error(error);
            }
        }

        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);

            debounceTimer = setTimeout(function () {
                loadStudents(1);
            }, 300);
        });

        previousButton.addEventListener('click', function () {
            if (currentPage > 1) {
                loadStudents(currentPage - 1);
            }
        });

        nextButton.addEventListener('click', function () {
            if (currentPage < lastPage) {
                loadStudents(currentPage + 1);
            }
        });

        loadStudents();
    </script>
@endsection
