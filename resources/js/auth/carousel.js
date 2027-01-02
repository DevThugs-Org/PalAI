const panel = document.querySelector('aside');
const controls = panel.querySelector('.toolbar');
const play = controls.querySelector('#play');
const scenes = [...panel.querySelectorAll('.scene')];
const dots = [...controls.querySelectorAll('[data-index]')];
const still = matchMedia('(prefers-reduced-motion: reduce), (max-width:1023px)');
let index = 0, timer, touch, revision = 0;
controls.hidden = false;
function pause(){
    clearInterval(timer);
    timer = null;
    revision++;
    play.textContent = play.dataset.play;
    panel.classList.remove('running');
}
function select(i){
    index = i;
    scenes.forEach((scene,j) => {
        scene.setAttribute('aria-hidden',String(i !== j));
        dots[j].setAttribute('aria-pressed',String(i === j));
    });
}
async function show(next){
    const id = ++revision;
    const i = (next + scenes.length) % scenes.length;
    const scene = scenes[i];
    if (!scene.querySelector('img')){
        const image = new Image();
        image.alt = '';
        image.className = 'photo';
        image.src = scene.dataset.src;
        try { await image.decode(); } catch { pause(); return; }
        if (id !== revision) return;
        scene.prepend(image);
    }
    select(i);
}
function run(){
    if (still.matches || document.hidden) return;
    play.textContent = play.dataset.pause;
    panel.classList.add('running');
    timer = setInterval(()=>show(index+1),7000);
}
function init(){
    pause();
    play.hidden = still.matches;
}
init();
select(0);
if (!navigator.connection?.saveData && !document.activeElement.closest('main,header')) run();
controls.onclick = e => {
    const button = e.target.closest('button');
    if (!button) return;
    if (button===play) return timer ? pause() : run();
    pause();
    show(button.dataset.move ? index+Number(button.dataset.move) : Number(button.dataset.index));
};
controls.onkeydown = e => {
    const map = {ArrowLeft:index-1,ArrowRight:index+1,Home:0,End:3};
    if (!Object.hasOwn(map,e.key)) return;
    e.preventDefault();
    pause();
    show(map[e.key]);
};
panel.ontouchstart = e => {pause();touch=e.touches[0];};
panel.ontouchend = e => {
    if(!touch) return;
    const dx=e.changedTouches[0].clientX-touch.clientX;
    if(Math.abs(dx)>Math.max(48,Math.abs(e.changedTouches[0].clientY-touch.clientY)*1.5)) show(index-Math.sign(dx));
    touch=null;
};
panel.onmouseenter = pause;
document.addEventListener('focusin',e=>{if(e.target!==play) pause();});
for(const type of ['input','submit','visibilitychange']) document.addEventListener(type,pause);
addEventListener('pagehide',pause);
still.addEventListener('change',init);
