
/*! TinyCharts.js - minimal bar & pie charts (not Chart.js) */
(function(global){
  function drawBar(ctx, labels, data){
    const w = ctx.canvas.width, h = ctx.canvas.height;
    ctx.clearRect(0,0,w,h);
    const max = Math.max(1, Math.max.apply(null, data));
    const pad = 30, bw = Math.max(20, (w - pad*2) / data.length * 0.6);
    const gap = (w - pad*2) / data.length * 0.4;
    
    // Eje X con color del tema (negro)
    ctx.strokeStyle = '#000000'; 
    ctx.lineWidth = 2;
    ctx.beginPath(); 
    ctx.moveTo(pad, h-pad); 
    ctx.lineTo(w-pad, h-pad); 
    ctx.stroke();
    
    data.forEach((v,i)=>{
      const x = pad + i*(bw+gap) + gap/2;
      const bh = Math.max(5, (h-pad*2) * (v/max));
      
      // Barras en rojo (#DC143C)
      ctx.fillStyle = '#DC143C';
      ctx.fillRect(x, h-pad-bh, bw, bh);
      
      // Borde negro en las barras
      ctx.strokeStyle = '#000000';
      ctx.lineWidth = 2;
      ctx.strokeRect(x, h-pad-bh, bw, bh);
      
      // Textos en negro
      ctx.fillStyle = '#000000'; 
      ctx.font = `${Math.max(10, Math.min(12, w/50))}px Inter, sans-serif`;
      ctx.textAlign = 'center';
      
      // Etiqueta del eje X
      ctx.fillText(labels[i] || '', x + bw/2, h-pad+16);
      
      // Valor encima de la barra (blanco para contraste sobre rojo)
      if (v > 0) {
        ctx.fillStyle = '#FFFFFF';
        ctx.font = `bold ${Math.max(10, Math.min(14, w/40))}px Inter, sans-serif`;
        ctx.fillText(String(v), x + bw/2, h-pad-bh-6);
      }
    });
  }
  function drawPie(ctx, labels, data){
    const w = ctx.canvas.width, h = ctx.canvas.height;
    ctx.clearRect(0,0,w,h);
    const sum = data.reduce((a,b)=>a+b,0)||1;
    const cx = w/3, cy = h/2, r = Math.min(w/3, h/2) - 20;
    let start = -Math.PI/2;
    
    // Paleta de colores del landing: rojo y negro
    const colors = ['#DC143C', '#000000', '#DC143C', '#000000', '#DC143C', '#000000', '#DC143C', '#000000'];
    
    data.forEach((v,i)=>{
      const ang = (v/sum)*Math.PI*2;
      
      // Color sólido (rojo o negro alternado)
      const color = colors[i % colors.length];
      
      ctx.beginPath();
      ctx.moveTo(cx,cy);
      ctx.arc(cx,cy,r,start,start+ang);
      ctx.closePath();
      ctx.fillStyle = color;
      ctx.fill();
      
      // Borde negro
      ctx.strokeStyle = '#000000';
      ctx.lineWidth = 2;
      ctx.stroke();
      
      start += ang;
    });
    
    // Leyenda mejorada
    const legendX = cx + r + 30;
    const legendStartY = Math.max(20, cy - (labels.length * 16) / 2);
    
    ctx.font = `${Math.max(10, Math.min(12, w/40))}px Inter, sans-serif`;
    
    labels.forEach((lb,i)=>{
      const y = legendStartY + i*18;
      const percentage = ((data[i]/sum)*100).toFixed(1);
      
      // Indicador de color
      const color = colors[i % colors.length];
      ctx.fillStyle = color;
      ctx.fillRect(legendX, y-8, 12, 12);
      ctx.strokeStyle = '#000000';
      ctx.lineWidth = 1;
      ctx.strokeRect(legendX, y-8, 12, 12);
      
      // Texto de la leyenda (negro)
      ctx.fillStyle = '#000000';
      ctx.textAlign = 'left';
      const text = `${lb || 'Sin datos'} (${data[i]} - ${percentage}%)`;
      ctx.fillText(text, legendX + 18, y + 2);
    });
  }
  global.TinyCharts = { drawBar, drawPie };
})(this);
