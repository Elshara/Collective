"""Makes collective/Look/icons.svg of the Lucide icons that the program uses: python3 build/icons.py

Every icon that is named in the program is taken along by itself. The icons come from the npm package lucide-static, which is
fetched if it is not there yet. An alias is written name=lucide-name.
"""
import re, os, subprocess, sys, tempfile
root=os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))),'')
store=os.path.join(os.environ.get('BENCH','/tmp/collective-bench'),'lucide')
src=os.path.join(store,'package/icons/')
if not os.path.isdir(src):
    os.makedirs(store,exist_ok=True)
    name=subprocess.run(['npm','pack','lucide-static@1.96.0','--silent'],cwd=store,check=True,capture_output=True,text=True).stdout.strip().split()[-1]
    subprocess.run(['tar','xzf',name],cwd=store,check=True)
alias={'bar-chart':'chart-column','help-circle':'circle-question-mark','messages':'messages-square','settings':'settings','link':'link','link-2':'link-2','heading':'heading','home':'house','edit':'square-pen','alert':'triangle-alert','more':'ellipsis','more-vertical':'ellipsis-vertical','unlock':'lock-open','filter':'funnel','sort':'arrow-up-down','sliders':'sliders-horizontal','check-square':'square-check','circle-dashed':'circle-dashed','grid':'layout-grid','trash':'trash-2','close':'x','pin-off':'pin-off','mouse-pointer':'mouse-pointer-click','grip':'grip-vertical','fediverse':'share-2','webhook':'webhook','wallet':'wallet','send':'send','kanban':'square-kanban','timeline':'chart-gantt','tree':'list-tree','slideshow':'presentation','chart-pie':'chart-pie','chart-line':'chart-line','code-block':'square-code','undo':'undo-2','redo':'redo-2','indent':'list-indent-increase','outdent':'list-indent-decrease','clear-format':'remove-formatting','justify':'text-align-justify','align-left':'text-align-start','align-center':'text-align-center','align-right':'text-align-end','quote':'text-quote','table':'table','sum':'sigma','spell':'spell-check','fullscreen':'maximize','fullscreen-off':'minimize','video':'video','volume':'volume-2','mute':'volume-x','robot':'bot','magic':'wand-sparkles','warning':'triangle-alert','ban':'ban','unfollow':'user-minus','library':'library','split':'split','merge':'merge','move':'folder-input','history':'history','restore':'rotate-ccw','import':'download','export':'upload','upload':'cloud-upload','download':'download','columns':'columns-3','accordion':'panels-top-left','rows-3':'rows-3','gauge':'gauge','ear':'ear','translate':'languages','cloud':'cloud','plug':'plug','puzzle':'puzzle','update':'refresh-cw','network':'network','dollar':'circle-dollar-sign','gift':'gift','receipt':'receipt','coins':'coins','ticket':'ticket','qr-code':'qr-code','fingerprint':'fingerprint-pattern','key':'key-round','person':'user'}
names='''home edit alert more more-vertical unlock filter sort sliders check-square grid trash close grip fediverse webhook wallet send kanban timeline tree slideshow chart-pie chart-line code-block undo redo indent outdent clear-format justify align-left align-center align-right quote table sum spell fullscreen fullscreen-off video volume mute robot magic warning ban unfollow library split merge move history restore import export upload download columns accordion rows-3 gauge ear translate cloud plug puzzle update network dollar gift receipt coins ticket qr-code fingerprint key person
user users user-plus user-check user-x user-cog user-round-search globe shield shield-check shield-alert settings crown pencil heart mail shopping-bag box message-square message-circle newspaper image images music file file-text file-plus calendar calendar-clock calendar-range calendar-plus calendar-check bar-chart help-circle messages book-open book link circle-dashed briefcase graduation-cap star target type life-buoy megaphone layout layout-dashboard layout-template hash shapes list-filter smile mouse-pointer zap award circle-dot list-checks check clock timer palette map-pin map phone languages code lock eye eye-off tag tags bookmark bookmark-check bookmark-plus reply repeat-2 share share-2 thumbs-up thumbs-down flag bell bell-off bell-ring search plus minus circle-plus circle-check circle-x circle-alert info arrow-up arrow-down arrow-left arrow-right arrow-up-right chevron-up chevron-down chevron-left chevron-right chevrons-up-down external-link copy clipboard clipboard-list scissors save printer log-in log-out power sun moon monitor smartphone tablet laptop rss wifi server database folder folder-open folder-plus archive package truck store shopping-cart credit-card banknote landmark bitcoin percent calculator trending-up trending-down flame sparkles rocket trophy medal cake coffee utensils cooking-pot apple leaf sprout tree-pine flower dog cat bird fish paw-print bug car bike plane train-front ship bus house building building-2 school hospital church tent mountain waves umbrella snowflake cloud-rain camera camera-off film clapperboard play pause square circle triangle hexagon octagon mic mic-off headphones radio disc podcast guitar piano drama gamepad-2 dice-5 brush paintbrush pen-tool ruler hammer wrench cog lightbulb brain atom microscope flask-conical dna stethoscope pill activity heart-pulse baby hand handshake hand-heart hand-coins party-popper anchor compass navigation locate signpost milestone flag-triangle-right scale gavel scroll scroll-text sticky-note notebook-pen list list-ordered list-todo bold italic underline strikethrough subscript superscript heading heading-1 heading-2 heading-3 heading-4 pilcrow highlighter baseline case-sensitive wrap-text separator-horizontal separator-vertical panel-left panel-right panel-top sidebar rows-2 gallery-horizontal gallery-vertical square-play file-video file-audio file-image file-archive file-code file-spreadsheet file-check file-x at-sign badge-check badge badge-alert workflow git-branch git-merge git-fork blocks component toggle-left toggle-right keyboard mouse accessibility contrast zoom-in zoom-out rotate-cw rotate-ccw crop move-up move-down loader circle-stop hourglass alarm-clock infinity key-round scan-face vote pin pin-off paperclip inbox outdent-x'''.split()
import glob
used=set()
for f in glob.glob(root+'collective/**/*.php',recursive=True):
    used|=set(re.findall(r"'icon' => '([\w-]+)'",open(f,encoding='utf-8').read()))
    used|=set(re.findall(r"Icon::show\('([\w-]+)'",open(f,encoding='utf-8').read()))
    # a door has its icon behind its title, answers have theirs in a list, and some stand for a missing one. Not all of these words are icons
    text=open(f,encoding='utf-8').read()
    behind=re.findall(r"\[(?:'(?:[^'\\]|\\.)*'|t\('(?:[^'\\]|\\.)*'\)|\$[^,\[\]]{1,60}), '([a-z][a-z0-9]*(?:-[a-z0-9]+)*)'",text)+re.findall(r"\?[?:] '([a-z][a-z0-9-]*)'",text)
    for block in re.findall(r"'icons' => \[(.*?)\]",text,flags=re.S): behind+=re.findall(r"=> '([\w-]+)'",block)
    used|={n for n in behind if n in alias or os.path.exists(src+n+'.svg')}
for f in glob.glob(root+'collective/Scripts/**/*.js',recursive=True):
    used|=set(re.findall(r"icon\('([\w-]+)'",open(f,encoding='utf-8').read())); used|=set(re.findall(r"icon: '([\w-]+)'",open(f,encoding='utf-8').read()))
    # every quoted word in the scripts that is the name of an icon: many are chosen through a variable
    used|={n for n in re.findall(r"'([a-z][a-z0-9]*(?:-[a-z0-9]+)*)'",open(f,encoding='utf-8').read()) if n in alias or os.path.exists(src+n+'.svg')}
missing=[]; out=[]
for n in sorted(set(names)|used):
    p=src+alias.get(n,n)+'.svg'
    if not os.path.exists(p): 
        if n in used: missing.append(n)
        elif len(sys.argv)>1: print('not found:',n)
        continue
    s=open(p,encoding='utf-8').read()
    inner=re.sub(r'\s*/>','/>',re.sub(r'>\s+<','><',re.sub(r'.*?<svg[^>]*>','',s,flags=re.S).replace('</svg>','').strip()))
    out.append(f'<symbol id="{n}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{inner}</symbol>')
os.makedirs(root+'collective/Look',exist_ok=True)
open(root+'collective/Look/icons.svg','w',encoding='utf-8').write('<!-- Lucide icons, https://lucide.dev, ISC licence, see docs/licences/lucide.txt -->\n<svg xmlns="http://www.w3.org/2000/svg">\n'+'\n'.join(out)+'\n</svg>\n')
print(len(out),'icons; used but missing:',missing)
