<?php
function bacaCsv(string $path): array {
    $f=fopen($path,'r'); $a=(string)fgets($f); rewind($f);
    $d=[',','; ',"\t"]; $n=[substr_count($a,','),substr_count($a,';'),substr_count($a,"\t")];
    $p=trim($d[array_search(max($n),$n)],' ') ?: "\t";
    $rows=[];
    while(($r=fgetcsv($f,0,$p,'"',''))!==false) if(trim(implode('',$r))!=='') $rows[]=$r;
    fclose($f);
    if(count($rows)<2) throw new RuntimeException('File harus berisi header dan data.');
    if(!preg_match('//u',implode('',array_merge(...$rows)))) throw new RuntimeException('Simpan file sebagai CSV UTF-8.');
    $head=array_map('trim',array_shift($rows));
    $head[0]=preg_replace('/^\xEF\xBB\xBF/','',$head[0]);
    return ['head'=>$head,'rows'=>$rows];
}
// Angka, "Rp 8.000", "1,5 kg", atau skala teks. null jika tidak dikenali.
function keAngka($v): ?float {
    $s=strtolower(trim((string)$v));
    $skala=['sangat buruk'=>1,'buruk'=>2,'cukup'=>3,'baik'=>4,'sangat baik'=>5,
     'sangat tidak setuju'=>1,'tidak setuju'=>2,'netral'=>3,'setuju'=>4,'sangat setuju'=>5,
     'sangat tidak penting'=>1,'tidak penting'=>2,'cukup penting'=>3,'penting'=>4,'sangat penting'=>5];
    if(isset($skala[$s])) return $skala[$s];
    if(!preg_match('/^(?:rp\.?\s*)?(\d[\d.,]*)\s*(?:%|[a-z]{1,5})?$/',$s,$m)) return null;
    $x=$m[1];
    if(preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/',$x)) $x=str_replace('.','',$x);
    $x=str_replace(',','.',$x);
    return is_numeric($x)?(float)$x:null;
}
// Tebakan awal; pengguna tetap bisa mengubahnya
function tebak(array $d): array {
    $angka=[]; $alt=null;
    foreach($d['head'] as $i=>$h){
        if($alt===null && preg_match('/alternatif|aplikasi|dompet|produk|merek|merk|pilihan/i',$h)) { $alt=$i; continue; }
        if(preg_match('/^(no|id)([ _.]|$)|tanggal|timestamp|nomor|telepon|responden|email/i',$h)) continue;
        $kol=array_column($d['rows'],$i);
        if(!$kol || count(array_filter($kol,fn($v)=>keAngka($v)!==null))<count($kol)) continue;
        if(!preg_match('/bobot|penting/i',$h)) $angka[]=$i;
    }
    return ['alt'=>$alt??0,'kriteria'=>$angka];
}
function olahPemetaan(array $d,array $in): array {
    $head=$d['head']; $alt=(int)($in['alt']??-1); $min=max(1,(int)($in['minimum']??1));
    $krit=array_values(array_filter(array_map('intval',array_keys($in['pakai']??[])),fn($i)=>isset($head[$i])&&$i!==$alt));
    if(!isset($head[$alt])||!$krit) throw new RuntimeException('Pilih kolom alternatif dan minimal satu kriteria.');
    $manual=[];
    foreach($krit as $i){ $w=trim($in['bobot'][$i]??''); if($w!=='') $manual[$i]=keAngka($w); }
    $sum=[]; $counts=[]; $w=[];
    $ambil=function($r,$c,$b) use($head){
        $x=keAngka($r[$c]??'');
        if($x===null) throw new RuntimeException("Baris $b, kolom {$head[$c]}: nilai kosong atau bukan angka.");
        return $x;
    };
    foreach($d['rows'] as $n=>$r){
        $b=$n+2; $nama=trim(preg_replace('/\s+/',' ',$r[$alt]??''));
        if($nama==='') throw new RuntimeException("Baris $b: nama alternatif kosong.");
        $key=strtolower($nama); $counts[$key]??=[$nama,0]; $counts[$key][1]++;
        foreach($krit as $i){
            $sum[$key][$i]=($sum[$key][$i]??0)+$ambil($r,$i,$b);
        }
    }
    if(!$manual) $w=array_fill_keys($krit,1.0);
    else {
        if(count($manual)!==count($krit)||in_array(null,$manual,true)||abs(array_sum($manual)-100)>0.01) throw new RuntimeException('Bobot harus diisi untuk semua kriteria dan berjumlah 100.');
        $w=$manual;
    }
    if(array_sum($w)<=0) throw new RuntimeException('Total bobot harus lebih dari 0.');
    $matrix=[]; $inc=[];
    foreach($sum as $key=>$v){
        [$nama,$n]=$counts[$key]; if($n<$min) continue;
        foreach($krit as $i) $matrix[$nama][]=$v[$i]/$n;
        $inc[$nama]=$n;
    }
    if(!$matrix) throw new RuntimeException('Tidak ada alternatif yang memenuhi batas responden.');
    $names=[]; $atr=[]; $weights=[];
    foreach($krit as $j=>$i){
        $atr[]=($in['atribut'][$i]??'')==='cost'?'cost':'benefit';
        $kol=array_column($matrix,$j);
        if(min($kol)<0||max($kol)<=0||($atr[$j]==='cost'&&min($kol)<=0)) throw new RuntimeException("Nilai kolom {$head[$i]} harus positif.");
        preg_match('/^.{0,100}/u',trim(str_replace('_',' ',preg_replace('/^(nilai|skor)[ _]+/i','',$head[$i]))),$m);
        $names[]=$m[0]; $weights[]=$w[$i]/array_sum($w);
    }
    return ['criteria'=>$names,'atribut'=>$atr,'weights'=>$weights,'matrix'=>$matrix,'included'=>$inc,
      'counts'=>array_column($counts,1,0),'total_responses'=>count($d['rows']),'minimum'=>$min];
}
