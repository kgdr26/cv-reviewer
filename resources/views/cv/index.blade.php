<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>CV Reviewer AI</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            color: #1f2937;
        }

        .container {
            width: 90%;
            max-width: 900px;
            margin: 50px auto;
        }

        .card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }

        h1 {
            margin-top: 0;
            font-size: 32px;
        }

        .subtitle {
            color: #6b7280;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: white;
        }

        button {
            border: none;
            background: #111827;
            color: white;
            padding: 12px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background: #000;
        }

        button:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 30px;
        }

        .loading.active {
            display: block;
        }

        .result {
            display: none;
        }

        .result.active {
            display: block;
        }

        .candidate {
            font-size: 26px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .summary {
            color: #4b5563;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .section {
            margin-top: 25px;
        }

        .section-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .skills {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .skill {
            background: #eef2ff;
            color: #3730a3;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 14px;
        }

        .experience-item,
        .education-item,
        .job-item {
            padding: 15px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            margin-bottom: 10px;
        }

        .company,
        .institution {
            font-weight: bold;
        }

        .position,
        .period {
            color: #6b7280;
            margin-top: 4px;
        }

        .job-item {
            background: #f9fafb;
        }

        .error {
            display: none;
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .error.active {
            display: block;
        }

        .job-input {
            margin-bottom: 15px;
            padding: 15px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            background: #f9fafb;
        }

        .job-input input,
        .job-input textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            margin-bottom: 10px;
        }

        .job-input textarea {
            resize: vertical;
            min-height: 80px;
        }

        .position-counter {
            color: #6b7280;
            font-size: 13px;
            margin-top: 8px;
        }

        .job-matching {
            margin-bottom: 20px;
        }

        .job-matching-header {
            margin-bottom: 10px;
        }

        .input-position {
            font-size: 18px;
            font-weight: bold;
        }

        .input-description {
            color: #6b7280;
            font-size: 14px;
            margin-top: 4px;
        }

        .match-item {
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            background: #f9fafb;
        }

        .match-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .match-position {
            font-weight: bold;
        }

        .match-percentage {
            font-size: 18px;
            font-weight: bold;
        }

        .match-bar {
            width: 100%;
            height: 8px;
            background: #e5e7eb;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 10px;
        }

        .match-bar-fill {
            height: 100%;
            background: #2563eb;
            border-radius: 10px;
        }

        .match-reason {
            color: #6b7280;
            font-size: 13px;
            margin-top: 10px;
            line-height: 1.5;
        }
    </style>
</head>

<body>

<div class="container">

    {{-- Upload Card --}}
    <div class="card">

        <h1>CV Reviewer AI</h1>

        <p class="subtitle">
            Upload CV untuk melakukan screening otomatis menggunakan AI.
        </p>

        <form id="screenForm">

            @csrf

            <div class="form-group">

                <label for="cv">
                    Pilih CV
                </label>

                <input
                    type="file"
                    name="cv"
                    id="cv"
                    accept=".pdf"
                    required
                >

            </div>

            <div class="form-group">

                <label>
                    Posisi yang Tersedia
                </label>

                <p style="color: #6b7280; font-size: 14px; margin-top: 0;">
                    Pilih maksimal 3 posisi untuk dibandingkan dengan CV kandidat.
                </p>

                <div id="jobPositions">

                    <div class="job-input">

                        <input
                            type="text"
                            name="positions[0][name]"
                            placeholder="Nama posisi, contoh: QC"
                            maxlength="100"
                        >

                        <textarea
                            name="positions[0][description]"
                            placeholder="Deskripsi posisi, contoh: Quality Control bidang software/programming, fokus pada software testing dan quality assurance."
                            maxlength="500"
                            rows="3"
                        ></textarea>

                    </div>

                </div>

                <button
                    type="button"
                    id="addPosition"
                    style="
                        margin-top: 10px;
                        background: white;
                        color: #111827;
                        border: 1px solid #d1d5db;
                    "
                >
                    + Tambah Posisi
                </button>

            </div>

            <button type="submit" id="screenButton">
                🔍 Screen CV
            </button>

        </form>

        <div class="error" id="errorMessage"></div>

    </div>


    {{-- Loading --}}
    <div class="card loading" id="loading">

        <h3>🤖 AI sedang menganalisis CV...</h3>

        <p>
            Mohon tunggu, CV sedang dibaca dan dianalisis oleh Qwen AI.
        </p>

    </div>


    {{-- Result --}}
    <div class="card result" id="result">

        <h2>📋 Hasil Screening CV</h2>

        <hr>

        <div class="candidate" id="candidateName"></div>

        <div class="summary" id="summary"></div>


        {{-- Skills --}}
        <div class="section">

            <div class="section-title">
                🛠️ Skills
            </div>

            <div class="skills" id="skills"></div>

        </div>


        {{-- Experience --}}
        <div class="section">

            <div class="section-title">
                💼 Pengalaman Kerja
            </div>

            <div id="experience"></div>

        </div>


        {{-- Education --}}
        <div class="section">

            <div class="section-title">
                🎓 Pendidikan
            </div>

            <div id="education"></div>

        </div>


        {{-- Job Matching --}}
        <div class="section">

            <div class="section-title">
                🎯 Kecocokan Posisi
            </div>

            <div id="jobMatching"></div>

        </div>

    </div>

</div>


<script>

const form = document.getElementById('screenForm');

const button = document.getElementById('screenButton');

const loading = document.getElementById('loading');

const result = document.getElementById('result');

const errorMessage = document.getElementById('errorMessage');

const jobPositions = document.getElementById('jobPositions');

const addPositionButton = document.getElementById('addPosition');

function ensureArray(value) {

    if (!value) {
        return [];
    }

    if (Array.isArray(value)) {
        return value;
    }

    return [value];
}

addPositionButton.addEventListener('click', function () {

    const currentPositions =
        document.querySelectorAll('#jobPositions .job-input').length;

    console.log('Tambah posisi diklik');
    console.log('Jumlah posisi sekarang:', currentPositions);

    if (currentPositions >= 3) {
        alert('Maksimal 3 posisi pekerjaan.');
        return;
    }

    const wrapper = document.createElement('div');

    wrapper.className = 'job-input';

    wrapper.innerHTML = `
        <input
            type="text"
            name="positions[${currentPositions}][name]"
            placeholder="Nama posisi, contoh: Backend Developer"
            maxlength="100"
        >

        <textarea
            name="positions[${currentPositions}][description]"
            placeholder="Deskripsi posisi dan bidangnya..."
            maxlength="500"
            rows="3"
        ></textarea>
    `;

    document
        .getElementById('jobPositions')
        .appendChild(wrapper);

});


form.addEventListener('submit', async function (event) {

    event.preventDefault();

    const fileInput = document.getElementById('cv');

    if (!fileInput.files.length) {
        return;
    }

    const formData = new FormData();

    formData.append('cv', fileInput.files[0]);

    const positionInputs =
        jobPositions.querySelectorAll('.job-input');

    positionInputs.forEach((item, index) => {

        const nameInput =
            item.querySelector('input');

        const descriptionInput =
            item.querySelector('textarea');

        const name =
            nameInput.value.trim();

        const description =
            descriptionInput.value.trim();

        if (name) {

            formData.append(
                `positions[${index}][name]`,
                name
            );

            formData.append(
                `positions[${index}][description]`,
                description
            );

        }

    });

    button.disabled = true;

    button.innerText = '⏳ Processing...';

    loading.classList.add('active');

    result.classList.remove('active');

    errorMessage.classList.remove('active');


    try {

        const response = await fetch(
            "{{ route('cv.screen') }}",
            {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN':
                        document.querySelector(
                            'input[name="_token"]'
                        ).value
                },
                body: formData
            }
        );


        const json = await response.json();


        if (!response.ok || !json.success) {

            throw new Error(
                json.message || 'Gagal melakukan screening CV.'
            );

        }


        const data = json.data;


        // Candidate
        document.getElementById('candidateName').innerText =
            data.candidate_name || '-';


        // Summary
        document.getElementById('summary').innerText =
            data.summary || '-';


        // Skills

        const skillsContainer =
            document.getElementById('skills');

        skillsContainer.innerHTML = '';

        ensureArray(data.skills).forEach(skill => {

            const span = document.createElement('span');

            span.className = 'skill';

            span.innerText = skill;

            skillsContainer.appendChild(span);

        });


        // Experience

        const experienceContainer =
            document.getElementById('experience');

        experienceContainer.innerHTML = '';

        ensureArray(data.experience).forEach(item => {

            const div = document.createElement('div');

            div.className = 'experience-item';

            div.innerHTML = `
                <div class="company">
                    ${item.company || '-'}
                </div>

                <div class="position">
                    ${item.position || '-'}
                </div>

                <div class="period">
                    ${item.period || '-'}
                </div>
            `;

            experienceContainer.appendChild(div);

        });


        // Education
        const educationContainer =
            document.getElementById('education');

        educationContainer.innerHTML = '';

        let educationData = data.education || [];

        if (!Array.isArray(educationData)) {
            educationData = [educationData];
        }

        educationData.forEach(item => {

            const div = document.createElement('div');

            div.className = 'education-item';

            div.innerHTML = `
                <div class="institution">
                    ${item.institution || '-'}
                </div>

                <div>
                    ${item.degree || '-'}
                </div>

                <div class="period">
                    ${item.period || '-'}
                </div>
            `;

            educationContainer.appendChild(div);
        });

        // Job Matching

        const jobMatchingContainer =
            document.getElementById('jobMatching');

        jobMatchingContainer.innerHTML = '';

        ensureArray(data.job_matching).forEach(job => {

            const wrapper = document.createElement('div');

            wrapper.className = 'job-matching';

            wrapper.innerHTML = `
                <div class="job-matching-header">

                    <div class="input-position">
                        ${job.input_position || '-'}
                    </div>

                    <div class="input-description">
                        ${job.input_description || ''}
                    </div>

                </div>
            `;

            const matches = Array.isArray(job.matches)
                ? job.matches
                : [];

            matches.forEach(match => {

                const percentage =
                    Number(match.match_percentage || 0);

                const item = document.createElement('div');

                item.className = 'match-item';

                item.innerHTML = `
                    <div class="match-header">

                        <div class="match-position">
                            ${match.position || '-'}
                        </div>

                        <div class="match-percentage">
                            ${percentage}%
                        </div>
                    </div>

                    <div class="match-bar">
                        <div
                            class="match-bar-fill"
                            style="width: ${percentage}%"
                        ></div>
                    </div>

                    <div class="match-reason">
                        ${match.reason || ''}
                    </div>
                `;

                wrapper.appendChild(item);

            });

            jobMatchingContainer.appendChild(wrapper);

        });

        loading.classList.remove('active');

        result.classList.add('active');


    } catch (error) {

            loading.classList.remove('active');

            errorMessage.innerText = error.message;

            errorMessage.classList.add('active');

        }

        finally {

            button.disabled = false;

            button.innerText = '🔍 Screen CV';

        }

    });

</script>

</body>
</html>