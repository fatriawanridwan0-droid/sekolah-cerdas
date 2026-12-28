@extends('layouts.app')
@section('title', 'Kenaikan Kelas')
@section('content')
<section class="auth-wrap">
  <div class="auth-shell">
    <div class="auth-header">
      <div class="auth-kicker">KENAIKAN KELAS</div>
      <h1>Promosi Siswa ke Kelas Selanjutnya</h1>
      <p>Memilih siswa yang akan diteruskan ke kelas berikutnya dan pembagian berdasarkan ranking.</p>
    </div>

    <div class="card">
      <div class="card-header">
        <h4>Siswa untuk Dikeluarkan</h4>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered" id="promotionTable">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Siswa</th>
                <th>NIS</th>
                <th>Kelas Saat Ini</th>
                <th>Ranking</th>
                <th>Pilih</th>
              </tr>
            </thead>
            <tbody>
              <!-- Data akan ditampilkan oleh Javascript -->
              <tr>
                <td colspan="6" class="text-center">Memuat data siswa...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h4>Opsi Pembagian</h4>
      </div>
      <div class="card-body">
        <form>
          <div class="row">
            <div class="col-md-6">
              <label>Target Kelas Baru</label>
              <select class="form-control" id="targetKelas">
                <option value="">Pilih kelas tujuan</option>
                <option value="6A">6A</option>
                <option value="6B">6B</option>
                <option value="6C">6C</option>
                <option value="6D">6D</option>
                <option value="6E">6E</option>
              </select>
            </div>
            <div class="col-md-4">
              <label>Metode Pembagian</label>
              <select class="form-control" id="pembagianMetode">
                <option value="manual">Manual (Guru Tentukan)</option>
                <option value="auto">Otomatis (Berdasarkan Ranking)</option>
                <option value="random">Random (Siswa Diakhiri)</option>
              </select>
            </div>
            <div class="col-md-2">
              <label>&nbsp;</label>
              <button type="submit" class="btn btn-primary btn-block" id="mulaiPromosi">Mulai Promosi</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="alert alert-info">
      <strong>Catatan:</strong> 
      - Sistem akan menghitung jumlah siswa per kelas tujuan.<br>
      - Jika jumlah siswa tidak habis dibagi jumlah kelas, sistem akan menampilkan peringatan.<br>
      - Fitur Random akan memilih siswa secara acak dan menampilkannya untuk koreksi guru.
    </div>
  </div>
</section>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Load data siswa
    loadPromotionData();
    
    function loadPromotionData() {
        $.ajax({
            url: '/api/promotion-students',
            type: 'GET',
            success: function(response) {
                // Tampilkan data siswa
                const tbody = $('#promotionTable tbody');
                tbody.empty();
                response.data.forEach((student, index) => {
                    const row = `<tr>
                        <td>${index + 1}</td>
                        <td>${student.nama}</td>
                        <td>${student.nis}</td>
                        <td>${student.kelas}</td>
                        <td>${student.ranking}</td>
                        <td><input type="checkbox" class="student-check" data-id="${student.id}" data-nis="${student.nis}"></td>
                    </tr>`;
                    tbody.append(row);
                });
            },
            error: function() {
                tbody.html('<tr><td colspan="6" class="text-center">Gagal memuat data</td></tr>');
            }
        });
    }
    
    $('#mulaiPromosi').click(function() {
        const selectedStudents = [];
        $('.student-check:checked').each(function() {
            selectedStudents.push($(this).data('id'));
        });
        
        const targetKelas = $('#targetKelas').val();
        const metode = $('#pembagianMetode').val();
        
        if (selectedStudents.length === 0) {
            alert('Pilih minimal 1 siswa untuk promosi.');
            return;
        }
        
        if (!targetKelas) {
            alert('Pilih kelas tujuan.');
            return;
        }
        
        $.ajax({
            url: '/api/promotion-process',
            type: 'POST',
            data: {
                selectedStudents: selectedStudents,
                targetKelas: targetKelas,
                metode: metode
            },
            success: function(response) {
                if (response.success) {
                    alert(response.message);
                    loadPromotionData();
                } else {
                    alert('Error: ' + (response.error || 'Terjadi kesalahan'));
                }
            },
            error: function() {
                alert('Gagal memproses promosi.');
            }
        });
    });
});
</script>
@endsection