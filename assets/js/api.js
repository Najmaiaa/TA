/* =========================================================
   LOVRA - FUNGSI DASAR API
   Semua permintaan PHP melewati file ini.
   ========================================================= */
(function () {
  const app = window.LOVRA;

  app.apiGet = async function (file, params = {}) {
    const url = new URL(app.API_BASE + file, document.baseURI);

    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null) {
        url.searchParams.set(key, value);
      }
    });

    const response = await fetch(url.toString(), {
      method: 'GET',
      cache: 'no-store',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    });

    let result;
    try {
      result = await response.json();
    } catch (error) {
      throw new Error('Respons server bukan JSON yang valid. Periksa file PHP.');
    }

    if (response.status === 401 && !window.location.pathname.toLowerCase().endsWith('/login.php')) {
      window.location.replace('login.php');
      throw new Error(result.message || 'Sesi berakhir.');
    }

    if (!response.ok || result.success === false) {
      throw new Error(result.message || 'Permintaan API gagal (HTTP ' + response.status + ').');
    }

    return result;
  };

  app.apiPost = async function (file, payload) {
    const response = await fetch(app.API_BASE + file, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify(payload)
    });

    let result;
    try {
      result = await response.json();
    } catch (error) {
      throw new Error('Respons server bukan JSON yang valid.');
    }

    if (response.status === 401 && file !== 'auth.php' && !window.location.pathname.toLowerCase().endsWith('/login.php')) {
      window.location.replace('login.php');
      throw new Error(result.message || 'Sesi berakhir.');
    }

    if (!response.ok || result.success === false) {
      throw new Error(result.message || 'Data gagal dikirim ke server.');
    }

    return result;
  };
})();
