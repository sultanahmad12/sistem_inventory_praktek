<?php

// 1. INTERFACE
// Memaksa class yang menggunakannya untuk membuat method getInfo()
interface IBarang {
    public function getInfo();
}

// 2. CLASS INDUK (Menerapkan Hak Akses / Access Modifiers & Properties)
class Produk implements IBarang {
    // Properties dengan hak akses yang berbeda
    protected $kodeBarang; // Bisa diakses oleh class ini dan anak-anaknya
    public $namaBarang;    // Bisa diakses dari mana saja bebas
    private $harga;        // Hanya bisa diakses dari dalam class ini saja

    public function __construct($kode, $nama, $harga) {
        $this->kodeBarang = $kode;
        $this->namaBarang = $nama;
        $this->harga = $harga;
    }

    // Method untuk mengambil harga (karena harganya private)
    public function getHarga() {
        return $this->harga;
    }

    // 3. POLYMORPHISM (Method ini nanti akan di-override oleh class anak)
    public function getInfo() {
        return "Produk Umum: " . $this->namaBarang . " - Rp " . $this->harga;
    }

    // 4. OVERLOADING (Simulasi Overloading di PHP dengan optional parameter)
    // Jika parameter $diskonNominal diisi, pakai nominal. Jika tidak, pakai persen.
    public function hitungHargaJual($diskonPersen, $diskonNominal = 0) {
        if ($diskonNominal > 0) {
            return $this->harga - $diskonNominal;
        }
        return $this->harga - ($this->harga * ($diskonPersen / 100));
    }
}

// 5. INHERITANCE (Menerapkan Pewarisan dengan kata kunci 'extends')
class BarangCair extends Produk {
    public $volumeLiter; // Property tambahan khusus class anak

    public function __construct($kode, $nama, $harga, $volumeLiter) {
        // Memanggil constructor class induk
        parent::__construct($kode, $nama, $harga); 
        $this->volumeLiter = $volumeLiter;
    }

    // POLYMORPHISM (Overriding / Menimpa method getInfo dari class induk)
    public function getInfo() {
        return "Barang Cair: " . $this->namaBarang . " (" . $this->volumeLiter . " Liter) - Rp " . $this->getHarga();
    }
}

// --- CARA PENGGUNAAN (Bisa Anda tunjukkan ke penguji) ---
/*
$catTembok = new BarangCair("BRG01", "Cat Dulux", 150000, 5);

// Menampilkan Polymorphism
echo $catTembok->getInfo(); 

// Menampilkan Overloading (menghitung diskon pakai persen vs nominal)
echo $catTembok->hitungHargaJual(10); // Diskon 10%
echo $catTembok->hitungHargaJual(0, 20000); // Diskon potongan Rp 20.000
*/
?>
