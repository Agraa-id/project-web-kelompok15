const apiUrlInput = document.querySelector('#apiUrl');
const loginForm = document.querySelector('#loginForm');
const loginButton = document.querySelector('#loginButton');
const logoutButton = document.querySelector('#logoutButton');
const credentialFields = document.querySelector('#credentialFields');
const authStatus = document.querySelector('#authStatus');
const programSection = document.querySelector('#programSection');
const programForm = document.querySelector('#programForm');
const programNameInput = document.querySelector('#programName');
const programDescriptionInput = document.querySelector('#programDescription');
const saveButton = document.querySelector('#saveButton');
const cancelEditButton = document.querySelector('#cancelEditButton');
const reloadButton = document.querySelector('#reloadButton');
const programStatus = document.querySelector('#programStatus');
const programList = document.querySelector('#programList');

let accessToken = sessionStorage.getItem('motocare_access_token');
let editingId = null;
const savedApiUrl = sessionStorage.getItem('motocare_api_url');
if (savedApiUrl) apiUrlInput.value = savedApiUrl;

function setNotice(element, message, type = '') {
  element.textContent = message;
  element.className = `notice${type ? ` ${type}` : ''}`;
}

function apiBaseUrl() {
  const value = apiUrlInput.value.trim().replace(/\/+$/, '');
  const url = new URL(value);
  if (!['http:', 'https:'].includes(url.protocol)) {
    throw new Error('Alamat API harus menggunakan HTTP atau HTTPS.');
  }
  return value.endsWith('/api') ? value : `${value}/api`;
}

function clearSession() {
  accessToken = null;
  sessionStorage.removeItem('motocare_access_token');
  sessionStorage.removeItem('motocare_token_expires_at');
  programSection.classList.add('hidden');
  credentialFields.classList.remove('hidden');
  logoutButton.classList.add('hidden');
  loginButton.classList.remove('hidden');
  resetProgramForm();
}

async function request(path, options = {}) {
  const baseUrl = apiBaseUrl();
  sessionStorage.setItem('motocare_api_url', apiUrlInput.value.trim());
  const headers = new Headers(options.headers || {});
  headers.set('Accept', 'application/json');
  if (accessToken) headers.set('Authorization', `Bearer ${accessToken}`);
  if (options.body && !(options.body instanceof FormData)) {
    headers.set('Content-Type', 'application/json');
  }

  let response;
  try {
    response = await fetch(`${baseUrl}${path}`, { ...options, headers });
  } catch (error) {
    throw new Error('Tidak dapat terhubung ke API. Periksa server Laravel, alamat API, dan konfigurasi CORS.');
  }

  const responseType = response.headers.get('content-type') || '';
  const data = responseType.includes('application/json') ? await response.json() : null;
  if (!response.ok) {
    if (response.status === 401 && accessToken) {
      clearSession();
      setNotice(authStatus, 'Sesi berakhir atau token tidak valid. Silakan login kembali.', 'error');
    }
    const validationMessages = data?.errors
      ? Object.values(data.errors).flat().join(' ')
      : '';
    throw new Error(validationMessages || data?.message || `Request gagal (${response.status}).`);
  }

  return data;
}

function renderPrograms(programs) {
  programList.replaceChildren();
  if (!programs.length) {
    const empty = document.createElement('p');
    empty.className = 'empty-state';
    empty.textContent = 'Belum ada program. Tambahkan program pertama di atas.';
    programList.append(empty);
    return;
  }

  for (const program of programs) {
    const card = document.createElement('article');
    card.className = 'program-card';

    const content = document.createElement('div');
    const id = document.createElement('span');
    id.className = 'program-id';
    id.textContent = `PROGRAM #${program.id}`;
    const name = document.createElement('h3');
    name.textContent = program.nama;
    const description = document.createElement('p');
    description.textContent = program.deskripsi;
    content.append(id, name, description);

    const actions = document.createElement('div');
    actions.className = 'card-actions';
    const edit = document.createElement('button');
    edit.className = 'button button-secondary';
    edit.type = 'button';
    edit.textContent = 'Edit';
    edit.addEventListener('click', () => startEdit(program));
    const remove = document.createElement('button');
    remove.className = 'button button-danger';
    remove.type = 'button';
    remove.textContent = 'Hapus';
    remove.addEventListener('click', () => deleteProgram(program));
    actions.append(edit, remove);

    card.append(content, actions);
    programList.append(card);
  }
}

async function loadPrograms() {
  setNotice(programStatus, 'Memuat daftar program…');
  reloadButton.disabled = true;
  try {
    const response = await request('/programs');
    if (!Array.isArray(response?.data)) {
      throw new Error('Respons API tidak berisi daftar program yang valid.');
    }
    renderPrograms(response.data);
    setNotice(programStatus, `${response.data.length} program berhasil dimuat dari Laravel API.`, 'success');
  } catch (error) {
    setNotice(programStatus, error.message, 'error');
  } finally {
    reloadButton.disabled = false;
  }
}

function resetProgramForm() {
  editingId = null;
  programForm.reset();
  saveButton.textContent = 'Tambah program';
  cancelEditButton.classList.add('hidden');
}

function startEdit(program) {
  editingId = program.id;
  programNameInput.value = program.nama;
  programDescriptionInput.value = program.deskripsi;
  saveButton.textContent = 'Simpan perubahan';
  cancelEditButton.classList.remove('hidden');
  programNameInput.focus();
  programForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  loginButton.disabled = true;
  setNotice(authStatus, 'Memeriksa akun…');
  try {
    const result = await request('/login', {
      method: 'POST',
      body: JSON.stringify({
        email: document.querySelector('#email').value.trim(),
        password: document.querySelector('#password').value,
      }),
    });
    accessToken = result.access_token;
    sessionStorage.setItem('motocare_access_token', accessToken);
    sessionStorage.setItem('motocare_token_expires_at', String(Date.now() + result.expires_in * 1000));
    document.querySelector('#password').value = '';
    programSection.classList.remove('hidden');
    credentialFields.classList.add('hidden');
    loginButton.classList.add('hidden');
    logoutButton.classList.remove('hidden');
    setNotice(authStatus, 'Login berhasil. Token Bearer aktif di sesi browser ini.', 'success');
    await loadPrograms();
  } catch (error) {
    setNotice(authStatus, error.message, 'error');
  } finally {
    loginButton.disabled = false;
  }
});

programForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  saveButton.disabled = true;
  const payload = JSON.stringify({
    nama: programNameInput.value.trim(),
    deskripsi: programDescriptionInput.value.trim(),
  });
  try {
    const isEditing = editingId !== null;
    const path = isEditing ? `/programs/${encodeURIComponent(editingId)}` : '/programs';
    await request(path, { method: isEditing ? 'PUT' : 'POST', body: payload });
    resetProgramForm();
    setNotice(programStatus, isEditing ? 'Program berhasil diperbarui.' : 'Program berhasil ditambahkan.', 'success');
    await loadPrograms();
  } catch (error) {
    setNotice(programStatus, error.message, 'error');
  } finally {
    saveButton.disabled = false;
  }
});

async function deleteProgram(program) {
  if (!window.confirm(`Hapus program "${program.nama}"?`)) return;
  try {
    await request(`/programs/${encodeURIComponent(program.id)}`, { method: 'DELETE' });
    setNotice(programStatus, 'Program berhasil dihapus.', 'success');
    await loadPrograms();
  } catch (error) {
    setNotice(programStatus, error.message, 'error');
  }
}

reloadButton.addEventListener('click', loadPrograms);
cancelEditButton.addEventListener('click', resetProgramForm);
logoutButton.addEventListener('click', () => {
  clearSession();
  setNotice(authStatus, 'Anda telah keluar. Token sesi sudah dihapus.');
});

const expiresAt = Number(sessionStorage.getItem('motocare_token_expires_at'));
if (accessToken && expiresAt > Date.now()) {
  programSection.classList.remove('hidden');
  credentialFields.classList.add('hidden');
  loginButton.classList.add('hidden');
  logoutButton.classList.remove('hidden');
  setNotice(authStatus, 'Sesi login dipulihkan dari tab browser ini.', 'success');
  loadPrograms();
} else if (accessToken) {
  clearSession();
  setNotice(authStatus, 'Sesi login sudah kedaluwarsa. Silakan login kembali.');
}
