"""Original artwork generator for the Furniture Store demo.

Every bundled product render, room scene and editorial image is drawn by this
script from basic shapes. No third party artwork or photography is used.

    python3 database/data/furniture-store/generate_images.py   (needs Pillow)
"""
import os
import random

from PIL import Image, ImageChops, ImageDraw, ImageFilter

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..', '..'))
PRODUCTS = os.path.join(ROOT, 'database/data/furniture-store/images/products')
JOURNAL = os.path.join(ROOT, 'database/data/furniture-store/images/journal')
SITE = os.path.join(ROOT, 'public/images/furniture-store')
S = 2  # supersampling factor

WOOD = {'oak': (188, 146, 102), 'walnut': (108, 74, 52), 'ash': (210, 186, 150), 'black': (52, 47, 43)}
CLOTH = {'linen': (214, 202, 182), 'moss': (101, 115, 91), 'clay': (176, 100, 70), 'ink': (66, 76, 92),
         'oat': (228, 219, 203), 'charcoal': (84, 80, 76), 'ochre': (192, 146, 70), 'white': (242, 238, 230)}
METAL = (62, 56, 50)
BRASS = (178, 142, 86)


def mix(a, b, t):
    return tuple(int(a[i] + (b[i] - a[i]) * t) for i in range(3))


def lighter(c, t=0.15):
    return mix(c, (255, 255, 255), t)


def darker(c, t=0.15):
    return mix(c, (20, 16, 12), t)


class Scene:
    def __init__(self, w, h, wall, floor, horizon):
        self.w, self.h = w, h
        self.img = Image.new('RGB', (w * S, h * S), wall)
        self.gradient((0, 0, w, horizon), lighter(wall, 0.18), wall)
        self.gradient((0, horizon, w, h), darker(floor, 0.05), lighter(floor, 0.12))
        self.ox, self.oy, self.k = 0, 0, 1.0

    def at(self, ox, oy, k):
        """Place the next drawing: local (0, 0) is the floor centre of an item."""
        self.ox, self.oy, self.k = ox, oy, k
        return self

    def p(self, x, y):
        return ((self.ox + x * self.k) * S, (self.oy + y * self.k) * S)

    def box(self, x0, y0, x1, y1):
        a, b = self.p(x0, y0), self.p(x1, y1)
        return [int(a[0]), int(a[1]), int(b[0]), int(b[1])]

    def gradient(self, area, top, bottom):
        x0, y0, x1, y1 = [int(v * S) for v in area]
        grad = Image.new('RGB', (1, 256))
        for i in range(256):
            grad.putpixel((0, i), mix(top, bottom, i / 255))
        self.img.paste(grad.resize((x1 - x0, y1 - y0)), (x0, y0))

    def fill(self, mask, color, shade=0.12):
        """Paint a mask with a soft top-light gradient."""
        bbox = mask.getbbox()
        if not bbox:
            return
        w, h = bbox[2] - bbox[0], bbox[3] - bbox[1]
        grad = Image.new('RGB', (1, 64))
        for i in range(64):
            grad.putpixel((0, i), mix(lighter(color, shade * 0.7), darker(color, shade), i / 63))
        self.img.paste(grad.resize((w, h)), bbox[:2], mask.crop(bbox))

    def mask(self):
        m = Image.new('L', self.img.size, 0)
        return m, ImageDraw.Draw(m)

    def rr(self, x0, y0, x1, y1, r, color, shade=0.12):
        m, d = self.mask()
        d.rounded_rectangle(self.box(x0, y0, x1, y1), int(r * self.k * S), fill=255)
        self.fill(m, color, shade)

    def poly(self, pts, color, shade=0.1):
        m, d = self.mask()
        d.polygon([self.p(*pt) for pt in pts], fill=255)
        self.fill(m, color, shade)

    def oval(self, x0, y0, x1, y1, color, shade=0.12):
        m, d = self.mask()
        d.ellipse(self.box(x0, y0, x1, y1), fill=255)
        self.fill(m, color, shade)

    def line(self, pts, color, width):
        d = ImageDraw.Draw(self.img)
        d.line([self.p(*pt) for pt in pts], fill=color, width=max(1, int(width * self.k * S)), joint='curve')
        r = width / 2
        for x, y in (pts[0], pts[-1]):
            d.ellipse(self.box(x - r, y - r, x + r, y + r), fill=color)

    def shadow(self, x, y, rx, ry, strength=80, blur=18):
        m, d = self.mask()
        d.ellipse(self.box(x - rx, y - ry, x + rx, y + ry), fill=strength)
        m = m.filter(ImageFilter.GaussianBlur(blur * self.k * S))
        dark = Image.new('RGB', self.img.size, (52, 38, 26))
        self.img.paste(dark, (0, 0), m)

    def light(self, x, y, rx, ry, strength=90, blur=60):
        m, d = self.mask()
        d.ellipse(self.box(x - rx, y - ry, x + rx, y + ry), fill=strength)
        m = m.filter(ImageFilter.GaussianBlur(blur * self.k * S))
        self.img.paste(Image.new('RGB', self.img.size, (255, 246, 224)), (0, 0), m)

    def save(self, path):
        os.makedirs(os.path.dirname(path), exist_ok=True)
        out = self.img.resize((self.w, self.h), Image.LANCZOS)
        rnd = random.Random(7)
        noise = Image.frombytes('L', (self.w // 2, self.h // 2), bytes(rnd.randrange(118, 139) for _ in range((self.w // 2) * (self.h // 2))))
        noise = noise.resize((self.w, self.h)).convert('RGB')
        out = ImageChops.add(out, noise, 1.0, -128)
        out.save(path, quality=86, optimize=True, progressive=True)


# Furniture. Local coordinates: x centred on 0, y = 0 is the floor, up is negative.

def legs(s, xs, top, color, width=16, splay=0):
    for x in xs:
        direction = -1 if x < 0 else 1
        s.line([(x, top), (x + direction * splay, -width / 2)], color, width)


def sofa(s, cloth, wood, width=640, seats=3):
    half = width / 2
    s.shadow(0, 2, half * 1.02, 24)
    legs(s, [-half + 50, half - 50], -70, wood, 20, 14)
    s.rr(-half + 40, -330, half - 40, -130, 46, darker(cloth, 0.04))
    step = (width - 140) / seats
    for i in range(seats):
        x = -half + 70 + i * step
        s.rr(x + 3, -348, x + step - 3, -170, 44, lighter(cloth, 0.04), 0.14)
    s.rr(-half + 20, -150, half - 20, -62, 22, darker(cloth, 0.1))
    for i in range(seats):
        x = -half + 70 + i * step
        s.rr(x + 2, -190, x + step - 2, -124, 26, lighter(cloth, 0.08), 0.14)
    for side in (-1, 1):
        x0, x1 = sorted((side * half, side * (half - 82)))
        s.rr(x0, -240, x1, -62, 36, cloth)


def cushion(s, x, y, size, color, tilt=0):
    r = size / 2
    s.poly([(x - r + tilt, y - r), (x, y - r + size * 0.08), (x + r + tilt, y - r), (x + r - size * 0.07, y), (x + r - tilt, y + r), (x, y + r - size * 0.08), (x - r - tilt, y + r), (x - r + size * 0.07, y)], color)


def armchair(s, cloth, wood):
    s.shadow(0, 2, 210, 22)
    legs(s, [-140, 140], -90, wood, 20, 26)
    s.rr(-128, -420, 128, -150, 96, cloth)
    s.rr(-150, -180, 150, -88, 24, darker(cloth, 0.08))
    s.rr(-118, -222, 118, -150, 30, lighter(cloth, 0.08), 0.16)
    for side in (-1, 1):
        x0, x1 = sorted((side * 195, side * 125))
        s.rr(x0, -270, x1, -90, 36, cloth)
        s.rr(x0 - 4, -282, x1 + 4, -252, 14, wood)


def ottoman(s, cloth, wood):
    s.shadow(0, 2, 190, 20)
    legs(s, [-120, 120], -80, wood, 18, 14)
    s.rr(-175, -200, 175, -70, 58, cloth, 0.18)
    s.line([(-160, -132), (160, -132)], darker(cloth, 0.14), 4)


def coffee_table(s, wood, width=520):
    half = width / 2
    s.shadow(0, 2, half, 24)
    legs(s, [-half + 70, half - 70], -190, darker(wood, 0.2), 24, 26)
    s.rr(-half + 60, -112, half - 60, -90, 8, darker(wood, 0.1))
    s.rr(-half, -222, half, -180, 20, wood, 0.18)
    s.rr(-60, -238, 80, -222, 3, CLOTH['white'])
    s.rr(-48, -252, 70, -238, 3, CLOTH['moss'])
    vase(s, CLOTH['clay'], 140, -222, 0.32, False)


def dining_table(s, wood, width=660):
    half = width / 2
    s.shadow(0, 2, half, 24)
    legs(s, [-half + 90, half - 90], -320, darker(wood, 0.18), 34, 30)
    s.rr(-half + 70, -322, half - 70, -292, 6, darker(wood, 0.1))
    s.rr(-half, -352, half, -316, 12, wood, 0.18)


def chair(s, wood, cloth):
    s.shadow(0, 2, 140, 18)
    s.line([(-70, -230), (-82, -8)], darker(wood, 0.25), 17)
    s.line([(70, -230), (82, -8)], darker(wood, 0.25), 17)
    s.line([(-105, -235), (-92, -500)], wood, 20)
    s.line([(105, -235), (92, -500)], wood, 20)
    s.rr(-112, -515, 112, -440, 34, wood, 0.18)
    for x in (-45, 0, 45):
        s.line([(x, -445), (x, -245)], darker(wood, 0.08), 13)
    legs(s, [-105, 105], -230, wood, 22, 24)
    s.rr(-130, -268, 130, -218, 22, cloth, 0.2)


def shell_chair(s, cloth, wood):
    s.shadow(0, 2, 150, 18)
    legs(s, [-70, 70], -230, darker(wood, 0.15), 18, 62)
    legs(s, [-30, 30], -230, wood, 18, 44)
    s.rr(-125, -480, 125, -255, 105, cloth, 0.18)
    s.rr(-145, -275, 145, -220, 27, darker(cloth, 0.06))


def bench(s, wood, cloth):
    s.shadow(0, 2, 290, 20)
    legs(s, [-220, 220], -190, wood, 28, 22)
    s.line([(-224, -90), (224, -90)], darker(wood, 0.1), 14)
    s.rr(-285, -210, 285, -172, 12, wood)
    s.rr(-275, -250, 275, -205, 22, cloth, 0.18)


def sideboard(s, wood, doors=4, width=620, height=270):
    half = width / 2
    s.shadow(0, 2, half, 22)
    legs(s, [-half + 50, half - 50], -90, darker(wood, 0.3), 16, 14)
    s.rr(-half, -height - 80, half, -80, 14, wood, 0.14)
    step = (width - 28) / doors
    for i in range(doors):
        x = -half + 14 + i * step
        s.rr(x + 4, -height - 66, x + step - 4, -94, 5, lighter(wood, 0.04), 0.08)
        t = x + 14
        while t < x + step - 10:
            s.line([(t, -height - 55), (t, -105)], darker(wood, 0.16), 4)
            t += 18
        s.line([(x + step / 2, -height - 10), (x + step / 2, -height + 30)], BRASS, 8)


def pendant(s, color, drop=520):
    s.light(0, -drop + 170, 210, 150, 70)
    s.line([(0, -drop - 600), (0, -drop)], METAL, 4)
    s.rr(-24, -drop - 8, 24, -drop + 30, 8, BRASS)
    s.oval(-175, -drop + 15, 175, -drop + 245, color, 0.2)
    s.poly([(-182, -drop + 130), (182, -drop + 130), (182, -drop + 260), (-182, -drop + 260)], s.img.getpixel((int(s.p(-230, -drop + 200)[0]), int(s.p(-230, -drop + 200)[1]))), 0)
    s.oval(-55, -drop + 108, 55, -drop + 156, (255, 238, 196), 0)


def floor_lamp(s, shade, metal=METAL):
    s.light(0, -500, 210, 170, 80)
    s.shadow(0, 0, 100, 12)
    s.oval(-80, -22, 80, 4, metal)
    s.line([(0, -10), (0, -520)], metal, 10)
    s.poly([(-70, -640), (70, -640), (130, -480), (-130, -480)], shade, 0.18)


def table_lamp(s, base, shade, x=0, y=0, k=1.0):
    old = (s.ox, s.oy, s.k)
    s.at(s.ox + x * s.k, s.oy + y * s.k, s.k * k)
    s.light(0, -240, 190, 150, 75)
    s.shadow(0, 0, 90, 10, 60)
    s.oval(-70, -170, 70, 0, base, 0.25)
    s.line([(0, -165), (0, -215)], BRASS, 12)
    s.poly([(-80, -330), (80, -330), (125, -200), (-125, -200)], shade, 0.14)
    s.ox, s.oy, s.k = old


def vase(s, color, x=0, y=0, k=1.0, stems=True):
    old = (s.ox, s.oy, s.k)
    s.at(s.ox + x * s.k, s.oy + y * s.k, s.k * k)
    s.shadow(0, 0, 110, 12, 60, 10)
    if stems:
        rnd = random.Random(3)
        for tx, ty in [(-160, -590), (-60, -680), (50, -620), (150, -540), (-120, -470)]:
            s.line([(0, -300), (tx * 0.4, (ty - 300) / 2), (tx, ty)], (112, 96, 66), 7)
            for _ in range(9):
                t = rnd.random()
                cx, cy = tx * (0.55 + t * 0.45), -300 + (ty + 300) * (0.55 + t * 0.45)
                side = rnd.choice((-1, 1))
                s.oval(min(cx + side * 6, cx + side * 46), cy - 15, max(cx + side * 6, cx + side * 46), cy + 9, CLOTH['moss'], 0.2)
    s.oval(-115, -260, 115, 0, color, 0.28)
    s.rr(-44, -325, 44, -230, 14, color, 0.2)
    s.oval(-52, -340, 52, -315, darker(color, 0.2))
    s.ox, s.oy, s.k = old


def bed(s, cloth, wood, width=700):
    half = width / 2
    s.shadow(0, 4, half + 20, 30)
    s.rr(-half + 10, -470, half - 10, -90, 60, wood if cloth is None else cloth)
    for i in range(1, 6):
        x = -half + i * width / 6
        s.line([(x, -440), (x, -270)], darker(cloth, 0.09), 4)
    legs(s, [-half + 30, half - 30], -80, darker(wood, 0.2), 24, 6)
    s.rr(-half, -150, half, -60, 12, wood)
    s.rr(-half + 15, -235, half - 15, -140, 34, CLOTH['white'], 0.1)
    for side in (-1, 1):
        x0, x1 = sorted((side * 25, side * (half - 55)))
        s.rr(x0, -305, x1, -212, 40, lighter(CLOTH['oat'], 0.35), 0.14)
    s.poly([(-half + 8, -215), (half - 8, -215), (half + 6, -100), (-half - 6, -100)], CLOTH['oat'], 0.08)
    s.poly([(-half + 6, -190), (half - 6, -190), (half + 1, -135), (-half - 1, -135)], CLOTH['clay'], 0.12)


def nightstand(s, wood):
    s.shadow(0, 2, 170, 18)
    legs(s, [-118, 118], -110, darker(wood, 0.2), 18, 10)
    s.rr(-160, -340, 160, -100, 18, wood)
    for y in (-326, -214):
        s.rr(-142, y, 142, y + 100, 8, lighter(wood, 0.06), 0.06)
        s.oval(-12, y + 40, 12, y + 62, BRASS)


def dresser(s, wood, width=480, rows=3, cols=2):
    half = width / 2
    s.shadow(0, 2, half, 22)
    legs(s, [-half + 40, half - 40], -80, darker(wood, 0.25), 20, 10)
    s.rr(-half, -460, half, -70, 16, wood)
    cw, rh = (width - 30) / cols, 366 / rows
    for r in range(rows):
        for c in range(cols):
            x, y = -half + 15 + c * cw, -446 + r * rh
            s.rr(x + 5, y + 5, x + cw - 5, y + rh - 5, 8, lighter(wood, 0.07), 0.07)
            s.line([(x + cw / 2 - 28, y + rh / 2), (x + cw / 2 + 28, y + rh / 2)], BRASS, 9)


def wardrobe(s, wood):
    s.shadow(0, 2, 250, 22)
    legs(s, [-200, 200], -70, darker(wood, 0.3), 22, 4)
    s.rr(-240, -720, 240, -60, 20, wood, 0.1)
    for x0, x1 in ((-224, -4), (4, 224)):
        s.rr(x0, -704, x1, -76, 10, lighter(wood, 0.05), 0.05)
    for x in (-30, 30):
        s.line([(x, -430), (x, -330)], BRASS, 10)


def mirror(s, wood):
    s.shadow(0, 2, 180, 16)
    s.rr(-150, -700, 150, -20, 150, wood)
    s.rr(-126, -676, 126, -44, 126, (196, 206, 204), 0.22)
    s.line([(-70, -470), (30, -590)], (232, 238, 236), 16)
    s.line([(-40, -420), (60, -540)], (232, 238, 236), 7)


def desk(s, wood, width=600):
    half = width / 2
    s.shadow(0, 2, half, 22)
    for side in (-1, 1):
        s.line([(side * (half - 45), -320), (side * (half - 20), -10)], METAL, 16)
        s.line([(side * (half - 150), -320), (side * (half - 45), -320)], METAL, 16)
    s.rr(20, -322, half - 30, -240, 8, wood)
    s.line([(110, -282), (190, -282)], BRASS, 9)
    s.rr(-half, -350, half, -318, 10, wood, 0.18)
    s.rr(-150, -366, 30, -350, 3, CLOTH['charcoal'])
    table_lamp(s, CLOTH['moss'], CLOTH['oat'], -half + 90, -350, 0.6)


def task_chair(s, cloth):
    s.shadow(0, 2, 150, 16)
    for x in (-130, -65, 65, 130):
        s.line([(0, -90), (x, -28)], METAL, 16)
        s.oval(x - 18, -36, x + 18, 0, METAL)
    s.line([(0, -90), (0, -230)], METAL, 22)
    s.line([(0, -260), (0, -350)], METAL, 30)
    s.rr(-120, -560, 120, -330, 70, cloth, 0.16)
    s.rr(-145, -280, 145, -215, 30, darker(cloth, 0.05))
    for side in (-1, 1):
        s.line([(side * 150, -350), (side * 160, -250)], METAL, 14)
        s.rr(side * 150 - 42, -372, side * 150 + 42, -345, 12, darker(cloth, 0.2))


def shelf(s, wood, width=420, levels=4):
    half = width / 2
    s.shadow(0, 2, half, 18)
    rnd = random.Random(11)
    for x in (-half + 10, half - 10):
        s.line([(x, -10), (x, -levels * 170 - 40)], darker(wood, 0.15), 20)
    colors = [CLOTH['moss'], CLOTH['clay'], CLOTH['ink'], CLOTH['oat'], CLOTH['ochre']]
    for level in range(levels):
        y = -40 - level * 170
        s.rr(-half, y - 18, half, y, 5, wood)
        x = -half + 40 + rnd.randrange(0, 60)
        if level % 2:
            vase(s, rnd.choice(colors), half - 100, y - 18, 0.34, False)
        for _ in range(rnd.randrange(4, 7)):
            w, h = rnd.randrange(22, 40), rnd.randrange(80, 128)
            s.rr(x, y - 18 - h, x + w, y - 18, 3, rnd.choice(colors))
            x += w + 3


def rug(s, color, accent, width=700, depth=230):
    half = width / 2
    s.poly([(-half * 0.8, -depth), (half * 0.8, -depth), (half, 0), (-half, 0)], color, 0.06)
    for t in (0.16, 0.3, 0.7, 0.84):
        y = -depth * (1 - t)
        edge = half * (0.8 + 0.2 * t) - 8
        s.line([(-edge, y), (edge, y)], accent, 9 if t in (0.16, 0.84) else 4)


def art(s, x0, y0, x1, y1, variant=0):
    s.rr(x0 + 10, y0 + 14, x1 + 10, y1 + 14, 2, (176, 162, 142), 0)
    s.rr(x0, y0, x1, y1, 2, WOOD['walnut'])
    s.rr(x0 + 10, y0 + 10, x1 - 10, y1 - 10, 0, CLOTH['white'], 0.02)
    w, h = x1 - x0, y1 - y0
    if variant % 2 == 0:
        s.oval(x0 + w * 0.22, y0 + h * 0.18, x0 + w * 0.66, y0 + h * 0.18 + w * 0.44, CLOTH['clay'])
        s.rr(x0 + w * 0.2, y0 + h * 0.62, x0 + w * 0.8, y0 + h * 0.8, 0, CLOTH['moss'])
    else:
        s.oval(x0 + w * 0.2, y0 + h * 0.45, x0 + w * 0.8, y0 + h * 1.0 - 20, CLOTH['moss'])
        s.rr(x0 + w * 0.3, y0 + h * 0.16, x0 + w * 0.7, y0 + h * 0.6, w * 0.2, CLOTH['ochre'])


def plant(s, pot=CLOTH['clay']):
    s.shadow(0, 2, 120, 14)
    rnd = random.Random(5)
    for _ in range(26):
        x, y = rnd.uniform(-130, 130), rnd.uniform(-560, -250)
        s.line([(0, -170), (x * 0.6, y + 60), (x, y)], (98, 92, 64), 6)
        s.oval(x - 48, y - 30, x + 48, y + 30, mix(CLOTH['moss'], (46, 70, 44), rnd.random()), 0.22)
    s.poly([(-85, -190), (85, -190), (62, 0), (-62, 0)], pot, 0.2)


# Catalogue renders

WALL = (226, 217, 203)
FLOOR = (201, 181, 154)
BACKDROPS = [((226, 217, 203), (198, 178, 150)), ((217, 214, 201), (186, 170, 145)), ((230, 215, 200), (190, 166, 140)), ((214, 207, 195), (178, 160, 138))]


def render(slug, draw, backdrop, scale, lift=0):
    wall, floor = BACKDROPS[backdrop % len(BACKDROPS)]
    scene = Scene(1000, 1000, wall, floor, 720)
    scene.light(230, 180, 260, 320, 55, 90)
    draw(scene.at(500, 815 - lift, scale))
    scene.save(os.path.join(PRODUCTS, slug + '.jpg'))


W, C = WOOD, CLOTH
# slug: (draw function for a finish, finish A, finish B, scale, lift)
ITEMS = {
    'alder-three-seat-sofa': (lambda s, f: (sofa(s, C[f], W['oak']), cushion(s, -200, -235, 110, C['clay'], 6)), 'linen', 'moss', 1.18, 0),
    'fenwick-two-seat-sofa': (lambda s, f: sofa(s, C[f], W['walnut'], 500, 2), 'clay', 'oat', 1.35, 0),
    'rowan-lounge-chair': (lambda s, f: armchair(s, C[f], W['walnut']), 'moss', 'ochre', 1.45, 0),
    'pebble-ottoman': (lambda s, f: ottoman(s, C[f], W['oak']), 'ochre', 'ink', 1.6, 0),
    'ridge-coffee-table': (lambda s, f: coffee_table(s, W[f]), 'oak', 'walnut', 1.4, 0),
    'harbour-media-console': (lambda s, f: (sideboard(s, W[f], 4, 660, 190), vase(s, C['oat'], -200, -270, 0.5), art(s, -60, -520, 170, -350)), 'walnut', 'oak', 1.22, 0),
    'meadow-dining-table': (lambda s, f: (dining_table(s, W[f]), vase(s, C['white'], 40, -352, 0.55)), 'oak', 'walnut', 1.24, 0),
    'spindle-dining-chair': (lambda s, f: chair(s, W[f], C['oat']), 'oak', 'black', 1.4, 0),
    'curlew-side-chair': (lambda s, f: shell_chair(s, C[f], W['ash']), 'clay', 'charcoal', 1.4, 0),
    'long-table-bench': (lambda s, f: bench(s, W[f], C['linen']), 'ash', 'walnut', 1.45, 0),
    'orchard-sideboard': (lambda s, f: (sideboard(s, W[f], 3, 560, 290), table_lamp(s, C['clay'], C['oat'], -160, -370, 0.6)), 'oak', 'black', 1.28, 0),
    'dome-pendant-light': (lambda s, f: pendant(s, C[f], 520), 'clay', 'moss', 1.3, 30),
    'hollow-upholstered-bed': (lambda s, f: bed(s, C[f], W['oak']), 'linen', 'ink', 1.2, 0),
    'wren-nightstand': (lambda s, f: (nightstand(s, W[f]), table_lamp(s, C['moss'], C['oat'], 0, -340, 0.7)), 'oak', 'walnut', 1.35, 0),
    'tallow-six-drawer-dresser': (lambda s, f: (dresser(s, W[f]), vase(s, C['charcoal'], -130, -460, 0.45)), 'ash', 'walnut', 1.25, 0),
    'quiet-oak-wardrobe': (lambda s, f: wardrobe(s, W[f]), 'oak', 'ash', 1.0, 0),
    'arch-floor-mirror': (lambda s, f: mirror(s, W[f]), 'walnut', 'ash', 1.02, 0),
    'ledger-writing-desk': (lambda s, f: desk(s, W[f]), 'walnut', 'oak', 1.32, 0),
    'tern-task-chair': (lambda s, f: task_chair(s, C[f]), 'charcoal', 'moss', 1.3, 0),
    'ladder-open-bookcase': (lambda s, f: shelf(s, W[f]), 'oak', 'black', 0.95, 0),
    'ember-table-lamp': (lambda s, f: (table_lamp(s, C[f], C['oat']),), 'clay', 'moss', 2.0, 0),
    'reed-floor-lamp': (lambda s, f: floor_lamp(s, C[f]), 'oat', 'ochre', 1.1, 0),
    'river-stoneware-vase': (lambda s, f: vase(s, C[f]), 'oat', 'charcoal', 1.1, 0),
    'field-stripe-rug': (lambda s, f: rug(s, C[f], C['white'], 740, 330), 'clay', 'moss', 1.15, 0),
}


def room(path, kind, w=1600, h=1000):
    walls = {'living': (222, 212, 196), 'dining': (196, 202, 184), 'bedroom': (222, 200, 183), 'workspace': (192, 198, 198), 'decor': (214, 196, 168), 'hero': (219, 208, 190), 'look': (190, 196, 176)}
    wall = walls[kind]
    horizon = int(h * 0.72)
    s = Scene(w, h, wall, (184, 156, 122), horizon)
    for i in range(1, 9):
        s.at(0, 0, 1)
        y = horizon + (h - horizon) * (i / 9) ** 1.3
        s.line([(0, y), (w, y)], (166, 138, 106), 2)
    s.at(0, 0, 1)
    wx = w * 0.07
    s.rr(wx, h * 0.1, wx + w * 0.2, h * 0.6, 8, lighter(wall, 0.6), 0.05)
    s.line([(wx + w * 0.1, h * 0.1), (wx + w * 0.1, h * 0.6)], darker(wall, 0.1), 9)
    s.line([(wx, h * 0.32), (wx + w * 0.2, h * 0.32)], darker(wall, 0.1), 9)
    s.light(w * 0.17, h * 0.36, w * 0.13, h * 0.28, 80, 80)
    base = h * 0.86
    k = h / 1000
    if kind in ('living', 'hero', 'look'):
        art(s, w * 0.47, h * 0.17, w * 0.57, h * 0.42, 0)
        art(s, w * 0.59, h * 0.21, w * 0.67, h * 0.38, 1)
        rug(s.at(w * 0.55, h * 0.97, k), C['oat'], C['clay'], 1150, 190)
        sofa(s.at(w * 0.56, base, k), C['moss' if kind == 'living' else 'linen'], W['oak'], 700)
        cushion(s, -220, -238, 120, C['clay'], 8)
        cushion(s, 220, -238, 110, C['ochre'], -8)
        floor_lamp(s.at(w * 0.85, base, k), C['oat'])
        plant(s.at(w * 0.27, base - 10 * k, k * 0.78))
        coffee_table(s.at(w * 0.54, h * 0.96, k * 0.72), W['walnut'])
    elif kind == 'dining':
        art(s, w * 0.62, h * 0.18, w * 0.75, h * 0.48, 1)
        pendant(s.at(w * 0.5, base, k), C['clay'], 540)
        chair(s.at(w * 0.37, base - 40 * k, k * 0.95), W['walnut'], C['oat'])
        chair(s.at(w * 0.63, base - 40 * k, k * 0.95), W['walnut'], C['oat'])
        dining_table(s.at(w * 0.5, base + 30 * k, k), W['oak'], 720)
        vase(s, C['white'], 0, -352, 0.55)
        sideboard(s.at(w * 0.85, base - 70 * k, k * 0.65), W['walnut'], 3, 480, 270)
    elif kind == 'bedroom':
        art(s, w * 0.51, h * 0.14, w * 0.65, h * 0.34, 0)
        nightstand(s.at(w * 0.31, base - 20 * k, k * 0.8), W['oak'])
        table_lamp(s, C['moss'], C['oat'], 0, -340, 0.75)
        nightstand(s.at(w * 0.85, base - 20 * k, k * 0.8), W['oak'])
        vase(s, C['clay'], 0, -340, 0.55)
        rug(s.at(w * 0.58, h * 0.98, k), C['clay'], C['oat'], 1150, 170)
        bed(s.at(w * 0.58, base + 20 * k, k), C['linen'], W['oak'])
    elif kind == 'workspace':
        shelf(s.at(w * 0.78, base - 40 * k, k * 0.85), W['oak'])
        art(s, w * 0.38, h * 0.18, w * 0.5, h * 0.4, 1)
        desk(s.at(w * 0.47, base, k), W['walnut'])
        task_chair(s.at(w * 0.5, base + 60 * k, k * 0.85), C['moss'])
        plant(s.at(w * 0.2, base, k * 0.8), C['oat'])
    else:
        sideboard(s.at(w * 0.55, base, k), W['walnut'], 4, 760, 240)
        mirror(s.at(w * 0.55, base - 320 * k, k * 0.55), W['ash'])
        vase(s.at(w * 0.55, base, k), C['oat'], -270, -320, 0.7)
        table_lamp(s, C['clay'], C['oat'], 270, -320, 0.85)
        plant(s.at(w * 0.92, base + 30 * k, k * 0.95))
    s.save(path)


def detail(path, kind):
    """Close, poster-like compositions for the journal."""
    scene = Scene(1400, 900, *[((214, 200, 180), (176, 148, 116)), ((188, 196, 178), (170, 146, 120)), ((224, 204, 188), (180, 152, 126)), ((196, 201, 203), (168, 150, 130))][kind], 650)
    k = 1.0
    if kind == 0:
        armchair(scene.at(560, 780, 1.25), C['clay'], W['walnut'])
        floor_lamp(scene.at(900, 780, k), C['oat'])
        plant(scene.at(1160, 790, 0.9))
    elif kind == 1:
        for i, finish in enumerate(('oak', 'walnut', 'black')):
            chair(scene.at(380 + i * 320, 780, 1.1), W[finish], C['oat'])
    elif kind == 2:
        sideboard(scene.at(700, 780, 1.3), W['oak'], 4, 700, 230)
        vase(scene, C['charcoal'], -230, -310, 0.7)
        table_lamp(scene, C['clay'], C['oat'], 200, -310, 0.8)
    else:
        shelf(scene.at(420, 800, 0.95), W['walnut'])
        ottoman(scene.at(880, 780, 1.2), C['moss'], W['oak'])
        pendant(scene.at(880, 780, 0.85), C['ochre'], 620)
    scene.save(path)


# Partner wordmarks in public/images/furniture-store/partners are hand-written SVG
# for fictional makers.


def logo(path):
    svg = ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="48" height="48">'
           '<path d="M6 44V22C6 12 14 4 24 4s18 8 18 18v22" fill="none" stroke="#33443a" stroke-width="3"/>'
           '<path d="M14 44V26c0-6 4-10 10-10s10 4 10 10v18" fill="none" stroke="#a75b3c" stroke-width="3"/>'
           '<path d="M2 44h44" stroke="#33443a" stroke-width="3"/></svg>\n')
    with open(path, 'w') as handle:
        handle.write(svg)


def main():
    for index, (slug, (draw, first, second, scale, lift)) in enumerate(ITEMS.items()):
        render(slug, lambda s: draw(s, first), index, scale, lift)
        render(slug + '-alt', lambda s: draw(s, second), index + 1, scale, lift)
    os.makedirs(SITE, exist_ok=True)
    logo(os.path.join(SITE, 'logo.svg'))
    room(os.path.join(SITE, 'lookbook.jpg'), 'look', 1600, 1100)
    for slug, kind in (('living-room', 'living'), ('dining-room', 'dining'), ('bedroom', 'bedroom'), ('workspace', 'workspace'), ('decor-lighting', 'decor')):
        room(os.path.join(SITE, 'rooms', slug + '.jpg'), kind, 1400, 1050)
    for name, kind in (('slide-1', 'hero'), ('slide-2', 'dining'), ('slide-3', 'bedroom'), ('collection-1', 'look'), ('collection-2', 'workspace')):
        room(os.path.join(SITE, name + '.jpg'), kind, 1920, 800)
    detail(os.path.join(SITE, 'craft.jpg'), 2)
    for index, name in enumerate(('slow-living-room', 'choosing-wood', 'sideboard-styling', 'small-space-light')):
        detail(os.path.join(JOURNAL, name + '.jpg'), index)
    placeholder = Scene(800, 800, WALL, FLOOR, 560)
    chair(placeholder.at(400, 660, 0.9), (170, 156, 136), (200, 190, 174))
    placeholder.save(os.path.join(SITE, 'placeholder.jpg'))


if __name__ == '__main__':
    main()
