# AnatoLab — Product Requirements Document (PRD)

## 1. Product Overview

**AnatoLab** is an interactive 3D anatomy learning platform that combines 3D anatomical exploration, conversational AI tutoring, voice interaction, spatial assessment, adaptive learning, simulation, and practical health education.

The platform is designed primarily for secondary-school learners (13–18), while supporting younger learners and more advanced students through age-appropriate learning modes.

The long-term vision is not to make students doctors. It is to give ordinary people a strong, understandable foundation in:

- Human anatomy
- Organ and body-part functions
- How body systems work together
- Healthy habits and prevention
- Basic disease awareness
- Nutrition and lifestyle
- Common warning signs and when professional care may be appropriate
- Safe, evidence-grounded health knowledge

The platform must clearly distinguish **education from diagnosis or medical advice**.

---

# 2. Product Vision

> **Learn the human body by seeing it, talking to it, exploring it, testing it, and understanding how to take care of it.**

AnatoLab should feel less like a digital textbook and more like an **interactive anatomy teacher + 3D laboratory + guided health-learning environment**.

Core learning loop:

**See → Ask → Understand → Manipulate → Predict → Practice → Assess → Reflect → Improve**

---

# 3. Product Goals

### Primary Goals

1. Make anatomy spatial, visual, interactive, and memorable.
2. Allow students to communicate naturally with an AI anatomy tutor.
3. Synchronize AI explanations with real-time 3D anatomical actions.
4. Detect misconceptions and adapt teaching.
5. Make learning enjoyable through missions, stories, simulations, and challenges.
6. Connect anatomy knowledge with practical everyday health education.
7. Support different ages and knowledge levels.
8. Give teachers useful insight into student understanding.
9. Keep medical and health information grounded in trusted sources.
10. Maintain a strong separation between educational explanation and medical diagnosis.

### Non-Goals

AnatoLab is not intended to:

- Diagnose diseases.
- Replace doctors or healthcare professionals.
- Prescribe medicines.
- Recommend individualized medical treatment.
- Provide emergency medical decision-making.
- Claim that a symptom definitively indicates a disease.

---

# 4. Existing / Already Implemented Features

## 4.1 Platform Foundation

- Laravel 11 backend
- PHP 8.3 with strict typing
- MySQL 8
- Redis
- Laravel Horizon
- Inertia.js 2
- Vue 3 Composition API
- TypeScript
- Vite
- Tailwind CSS

## 4.2 Interactive 3D Anatomy Viewer

- Three.js based 3D viewer
- Rotation
- Zoom
- Pan
- Structure selection
- Hotspot system
- Anatomical highlighting
- Camera focusing
- Layer visibility
- Cross-section support
- Render-on-demand optimization
- WebGL fallback/accessibility considerations

## 4.3 Anatomy Domain

- Body systems
- Organs
- Anatomical structures
- Structure relationships
- Model metadata
- Normalized anatomical anchor positions
- Organ/model APIs
- Caching

## 4.4 Explore Experience

- Organ-based exploration
- Interactive anatomy models
- Contextual structure information
- Guided exploration foundation

## 4.5 Learning Foundation

- Lessons
- Learning objectives
- Organ/system-based learning structure
- Lesson completion tracking

## 4.6 Assessment Foundation

- Multiple-choice questions
- Spatial questions
- Structure identification
- Mission/sequence assessment foundation
- Server-side answer validation
- Immediate feedback
- Mastery calculation foundation

## 4.7 AI Foundation

- Context-aware AI tutor architecture
- AI provider abstraction
- RAG architecture
- Knowledge-base structure
- Conversation history
- Educational safety validation
- AI explanation layer

## 4.8 Simulation Foundation

- Deterministic simulation/state-engine architecture
- Scenario definitions
- Visual directives
- AI explanation layer
- “What happens if...” scenario foundation

## 4.9 Progress and Analytics Foundation

- Learning events
- Learning mastery
- Attempt tracking
- Accuracy trends
- Progress dashboard foundation
- Personalized recommendation foundation

## 4.10 Asset Pipeline

- Anatomy asset processing
- Model optimization
- Asset provenance tracking
- Licensing/provenance register
- Z-Anatomy as a primary asset source
- BodyParts3D/Anatomography and NIH 3D as secondary/tertiary sources where appropriate

---

# 5. Planned / New Features

## 5.1 Conversational Voice Anatomy Tutor

The student can activate voice mode and communicate naturally with the tutor.

### Interaction

Student:

> “What is this?”

AI understands the currently selected structure and responds.

Student:

> “Why is it important?”

AI answers using the current anatomical context.

### Requirements

- Speech-to-text
- AI response generation
- Text-to-speech
- Conversation history
- Current 3D context
- Current lesson context
- Current learner level
- Voice selection
- Male/female voice options where supported
- Push-to-talk and optional continuous conversation
- Voice activity/listening indicator

The voice layer must remain provider-agnostic.

Recommended architecture:

```text
STT Provider
     ↓
Context Builder
     ↓
AI Tutor
     ↓
TTS Provider
```

Potential implementations can include open-source/local models or free-tier providers where legally and technically appropriate.

---

# 5.2 AI + Real-Time 3D Synchronization

This should become AnatoLab's primary differentiating feature.

The AI does not only speak.

It can request deterministic 3D actions.

Example:

```text
Student:
"Show me how blood travels through the heart."

AI:
"Let's follow the blood together."

3D:
Right Atrium
      ↓
Right Ventricle
      ↓
Pulmonary Artery
      ↓
Lungs
```

The AI should generate structured actions such as:

- Focus structure
- Highlight structure
- Rotate model
- Move camera
- Show/hide layer
- Start animation
- Trace pathway
- Compare structures
- Reveal relationship
- Start simulation

The 3D engine executes validated commands.

The LLM must not directly manipulate arbitrary Three.js state.

---

# 5.3 Point-and-Ask

Students can click any anatomical structure and ask:

- What is this?
- What does it do?
- Why is it important?
- What is it connected to?
- What happens if it stops working normally?
- How can I keep this part healthy?

The system automatically provides:

- Body system
- Organ
- Structure
- Lesson
- Current camera context
- Learner level

to the tutor.

---

# 5.4 “Show Me” Mode

The student can ask:

> “Show me how oxygenated blood travels.”

The system performs a guided 3D demonstration.

Flow:

**Question → Explanation → Highlight → Camera movement → Animation → Next structure → Explanation**

This should be deterministic and based on the anatomy knowledge graph.

---

# 5.5 AI Guided Anatomy Tours

AI can conduct a guided tour.

Example:

> “Let's explore the heart in five minutes.”

The tutor automatically guides:

1. Chambers
2. Valves
3. Major vessels
4. Blood flow
5. Heart function
6. Common health concepts
7. Short assessment

Students can interrupt the tour with questions.

---

# 5.6 Socratic Questioning

The tutor should sometimes answer with a question instead of immediately giving the answer.

Example:

> “What do you think happens after the blood leaves the right ventricle?”

The system evaluates the response and continues teaching.

---

# 5.7 Predict → Reveal → Explain

Before an animation or simulation:

> “What do you think happens next?”

Student predicts.

Then:

1. Show actual result.
2. Compare prediction.
3. Explain why.
4. Re-test if necessary.

This supports active learning instead of passive viewing.

---

# 5.8 Teach-Back Mode

The AI asks:

> “Now explain the blood circulation process to me in your own words.”

The student speaks or types.

The system identifies:

- Correct concepts
- Missing concepts
- Misconceptions
- Terminology issues
- Understanding level

It then provides targeted feedback.

---

# 5.9 Misconception Detection

The platform should maintain a structured misconception profile.

Example:

```text
Concept: Arteries

Misconception:
"All arteries carry oxygenated blood."

Detected:
3 times

Recommended intervention:
Pulmonary artery comparison
```

The system then creates a targeted learning activity.

---

# 5.10 Adaptive Learning

Learning should adapt based on:

- Accuracy
- Recency
- Spatial understanding
- Functional understanding
- Vocabulary
- Misconceptions
- Attempt history
- Difficulty
- Response confidence

Example:

```text
Structure Recognition: 92%
Spatial Understanding: 81%
Function Understanding: 64%
Blood Flow: 57%

Recommended:
Heart circulation practice
```

---

# 5.11 Age / Learning Modes

## Explorer / Kids Mode

Designed for younger learners.

Characteristics:

- Simple language
- Larger controls
- More animations
- Story-based lessons
- Character/narrator options
- Short activities
- More visual feedback
- Safer simplified explanations

## Student Mode

Designed primarily for ages 13–18.

- Scientific terminology
- Standard anatomy
- Spatial quizzes
- Missions
- Simulations
- AI tutoring
- Health education

## Advanced Mode

For university/pre-medical learners.

- Detailed anatomy
- Latin terminology
- Deeper physiology
- Anatomical relationships
- More difficult spatial assessment
- Advanced simulations
- Clinical correlation as educational context

---

# 5.12 Anatomy Story Mode

Convert anatomy lessons into interactive stories.

Example:

### “Journey of a Red Blood Cell”

The learner follows a red blood cell through:

Heart → Lungs → Heart → Body → Heart

At each stage:

- Identify structure
- Answer question
- Interact with 3D model
- Continue journey

---

# 5.13 Anatomy Missions

Examples:

- Trace the blood
- Find the oxygen pathway
- Locate the digestive route
- Identify the respiratory structures
- Connect brain regions to functions
- Find the structure responsible for a given function

---

# 5.14 Anatomy Escape Room

A multi-step challenge combining:

- Spatial identification
- Anatomy knowledge
- Logical reasoning
- Pathway tracing
- Prediction
- Time limits

Example:

> “Find why oxygen is not reaching the body.”

Students solve a sequence of anatomical clues.

---

# 5.15 Compare Structures

Students can request:

> “Compare artery and vein.”

The platform displays two structures simultaneously and synchronizes:

- Highlighting
- Camera
- Labels
- Structure properties
- Function
- Differences
- Similarities

---

# 5.16 Body Relationship Graph

Students can ask:

> “What is connected to this?”

The system displays the anatomical relationship graph.

Example:

```text
Heart
├── Right Atrium
├── Right Ventricle
├── Left Atrium
├── Left Ventricle
├── Aorta
└── Pulmonary Artery
```

---

# 6. Human Body Health Knowledge Layer

This is a major planned expansion.

AnatoLab should not stop at:

> “What is the organ?”

It should answer:

> “What does it do, how does it interact with the rest of the body, how can I generally take care of it, what can go wrong, and when should I seek professional help?”

This turns AnatoLab into a **human-body literacy platform**, not simply an anatomy viewer.

---

# 6.1 Organ Health Hub

Every major organ/structure can have a synchronized health section.

Example:

### Heart

```text
3D Anatomy
     ↓
Function
     ↓
Healthy Habits
     ↓
Nutrition
     ↓
Risk Factors
     ↓
Common Conditions
     ↓
Prevention
     ↓
Warning Signs
     ↓
When to Seek Professional Help
```

The health content remains linked to the selected anatomical structure.

---

# 6.2 “Keep It Healthy” Mode

When viewing an organ, the student can select:

> **How do I keep this healthy?**

The platform explains age-appropriate general health habits.

Examples may include:

- Physical activity
- Balanced nutrition
- Adequate sleep
- Hydration
- Avoiding tobacco
- Limiting harmful exposures
- Maintaining healthy routines
- Preventive healthcare

Content must be evidence-grounded and reviewed.

---

# 6.3 Food and Nutrition Connection

For relevant organs/body systems:

> “What foods support general health of this system?”

The platform can show educational nutrition categories rather than prescribing diets.

Example:

```text
Heart Health

Generally useful:
- Fruits
- Vegetables
- Whole grains
- Legumes
- Nuts/seeds
- Appropriate protein sources

Limit:
- Excess sodium
- Excess added sugar
- Excess highly processed foods
- Trans fats where present
```

The exact content should be evidence-based and culturally adaptable.

---

# 6.4 “What Should I Avoid?”

For each organ/system:

- Common harmful lifestyle factors
- Environmental risks
- Tobacco exposure
- Excess alcohol where age-appropriate
- Sleep deprivation
- Sedentary behavior
- Poor dietary patterns
- Unsafe practices

The platform should avoid presenting these as personalized medical instructions.

---

# 6.5 Disease Awareness

Students can explore:

### “What can go wrong?”

For each organ/system, show educational information about relevant conditions.

For each condition:

- What it is
- Which structure/system is involved
- Basic mechanism
- Common risk factors
- Common symptoms
- Prevention where evidence supports prevention
- How it is generally diagnosed
- General treatment categories
- When professional evaluation may be important

Important:

> **Symptoms shown in AnatoLab must never be presented as a diagnostic tool.**

Example:

```text
Chest pain

Possible causes can be numerous.

AnatoLab:
✓ explains the anatomy
✓ explains general causes
✓ teaches warning signs

AnatoLab does NOT:
✗ diagnose the student
✗ say "you have heart disease"
✗ prescribe treatment
```

---

# 6.6 “When Should I Get Help?”

This is a particularly useful health-literacy feature.

The platform can teach general red flags and encourage appropriate professional care.

Examples can include educational guidance for:

- Severe difficulty breathing
- Severe chest pain
- Sudden loss of consciousness
- Sudden neurological symptoms
- Severe allergic reactions
- Major bleeding

The exact emergency guidance must be carefully sourced and localized.

---

# 6.7 Body System Health Maps

Instead of learning organs independently:

```text
Cardiovascular System
       ↓
Heart
       ↓
Blood vessels
       ↓
Blood
       ↓
Lungs
       ↓
Oxygen exchange
```

The platform can show how lifestyle and health concepts affect multiple systems.

---

# 6.8 “My Body, A–Z” Learning Journey

A major long-term feature.

Students can complete a structured journey through the human body.

### Level 1 — Know It

Identify:

- Organs
- Structures
- Body systems

### Level 2 — Understand It

Learn:

- Function
- Relationships
- Pathways

### Level 3 — Protect It

Learn:

- Healthy habits
- Nutrition
- Prevention

### Level 4 — Recognize It

Learn:

- Common health conditions
- General warning signs
- Risk factors

### Level 5 — Apply It

Complete:

- Simulations
- Missions
- Case-based educational scenarios
- Teach-back
- Spatial assessment

The goal is **health literacy**, not medical qualification.

---

# 7. Health Knowledge Data Architecture

Health content should be separate from raw AI-generated responses.

Recommended structure:

```text
Body System
    ↓
Organ
    ↓
Structure
    ↓
Function
    ↓
Health Topics
    ├── Healthy Habits
    ├── Nutrition
    ├── Risk Factors
    ├── Conditions
    ├── Prevention
    ├── Warning Signs
    └── Professional Care Guidance
```

Each health statement should support:

- Source
- Source type
- Evidence/reference
- Review date
- Age suitability
- Region/language
- Content version
- Medical review status

---

# 8. Trusted Health Knowledge / RAG

Health content must use a higher evidence standard than ordinary conversational content.

Priority should be given to authoritative sources such as:

- Government health agencies
- Major public-health organizations
- Established medical institutions
- Peer-reviewed educational/medical literature
- Recognized clinical guidelines

The AI should retrieve approved content rather than freely inventing health claims.

---

# 9. AI Safety Rules

The AI must:

1. Clearly distinguish education from diagnosis.
2. Avoid diagnosing users.
3. Avoid personalized treatment plans.
4. Avoid medication prescriptions.
5. Avoid claiming certainty from symptoms.
6. Encourage professional care where appropriate.
7. Escalate emergency situations according to verified safety guidance.
8. Use age-appropriate explanations.
9. Cite or attribute health knowledge where appropriate.
10. Avoid fear-based explanations.

---

# 10. Teacher / Classroom Features

Planned:

- Teacher dashboard
- Live classroom anatomy
- Shared 3D scene
- Teacher annotations
- Live questions
- Class quizzes
- Class misconception map
- Student progress
- Weak-topic detection
- Assignment creation
- Lesson management

---

# 11. Collaborative Anatomy

Multiple learners can join the same anatomy session.

Capabilities:

- Shared model
- Shared camera state where appropriate
- Structure highlighting
- Pointer/annotation
- Voice communication
- Teacher controls
- Shared challenges

---

# 12. Advanced Assessment

Assessment types:

- MCQ
- Spatial identification
- Structure matching
- Trace-the-path
- Sequence ordering
- Voice answer
- Prediction
- Teach-back
- Mission
- Simulation outcome
- Compare-and-explain

Assessment should measure:

- Recall
- Spatial understanding
- Functional understanding
- Relationship understanding
- Application
- Misconception correction

---

# 13. Gamification

- XP
- Levels
- Achievements
- Streaks
- Missions
- Badges
- Progress map
- Unlockable anatomy systems
- Challenge mode
- Story progression
- Escape rooms

Gamification should reward learning behavior rather than only speed.

---

# 14. Personal Learning Profile

The system maintains a learner model:

```text
Learner
├── Age / Learning Mode
├── Anatomy Mastery
├── Spatial Mastery
├── Functional Mastery
├── Vocabulary
├── Misconceptions
├── Completed Lessons
├── Assessment History
├── Preferred Learning Style
└── Recommended Next Activities
```

---

# 15. Technical Architecture

## Backend

- Laravel 11
- PHP 8.3
- MySQL 8
- Redis
- Horizon
- Service-oriented architecture
- Contracts/interfaces
- Queue-based processing

## Frontend

- Vue 3
- TypeScript
- Inertia.js
- Three.js
- GSAP
- Tailwind CSS

## AI Architecture

```text
AI Provider Interface
STT Provider Interface
TTS Provider Interface
Embedding Provider Interface
```

Providers must be replaceable.

---

# 16. AI + 3D Command Architecture

The AI must not directly control the renderer.

```text
Student Input
      ↓
Context Builder
      ↓
AI Tutor
      ↓
Structured Tutor Response
      ↓
Command Validator
      ↓
3D Command Controller
      ↓
Three.js Viewer
```

Example:

```json
{
  "speech": "This is the left ventricle.",
  "actions": [
    {
      "type": "focus",
      "structure_id": "left_ventricle"
    },
    {
      "type": "highlight",
      "structure_id": "left_ventricle"
    }
  ]
}
```

Only supported and validated commands can execute.

---

# 17. Suggested Major Product Modules

```text
AnatoLab
│
├── Explore
├── Learn
├── Voice Tutor
├── 3D Lab
├── Missions
├── Simulations
├── Assessments
├── My Progress
├── My Body A–Z
├── Health Knowledge
├── Classroom
└── Teacher Dashboard
```

---

# 18. Recommended Development Priority

## Phase 1 — Existing Foundation

Complete and stabilize:

- 3D viewer
- Anatomy data
- Lessons
- Assessment
- AI/RAG
- Progress
- Simulation foundation

## Phase 2 — Signature Experience

Prioritize:

1. Voice tutor
2. Point-and-ask
3. AI → 3D synchronization
4. “Show me”
5. Guided anatomy tours

## Phase 3 — Intelligent Learning

Add:

1. Misconception detection
2. Adaptive learning
3. Predict → Reveal
4. Teach-back
5. Personalized recommendations

## Phase 4 — Fun Learning

Add:

1. Kids mode
2. Story mode
3. Missions
4. Escape room
5. Gamification

## Phase 5 — Human Body Literacy

Add:

1. My Body A–Z
2. Organ Health Hubs
3. Healthy habits
4. Nutrition education
5. Risk factors
6. Disease awareness
7. Prevention education
8. Warning signs
9. Professional-care guidance

## Phase 6 — Classroom

Add:

1. Teacher dashboard
2. Live classroom
3. Collaborative anatomy
4. Class analytics
5. Misconception maps

---

# 19. Core Product Differentiator

AnatoLab should not be positioned as:

> “A 3D anatomy website with an AI chatbot.”

Its core identity should be:

> **An interactive conversational anatomy and health-literacy platform where AI teaching, voice interaction, learner state, and real-time 3D anatomical visualization work together.**

The most important technical differentiator is:

**Conversational AI ↔ Learner Context ↔ Deterministic Anatomy Engine**

The most important educational differentiator is:

**Learning anatomy through active spatial interaction rather than passive memorization.**

The long-term human-value differentiator is:

**Connecting “What is this part?” with “What does it do?”, “How does it connect to the body?”, “How can I generally take care of it?”, and “What health problems can affect it?” — without pretending to replace a healthcare professional.**

---

# 20. Success Criteria

AnatoLab should ultimately allow a learner to:

- Identify major organs and structures.
- Explain their basic functions.
- Understand major body-system relationships.
- Trace important physiological pathways.
- Interact with anatomy spatially.
- Ask questions naturally using voice.
- Watch the AI demonstrate concepts in 3D.
- Explain concepts back in their own words.
- Correct common misconceptions.
- Understand general healthy behaviors.
- Understand basic disease and risk-factor concepts.
- Recognize general warning signs that may require professional attention.
- Navigate the human body from an A–Z learning map.
- Learn at an age-appropriate difficulty level.

The intended outcome is not:

> **“The student knows enough to be a doctor.”**

It is:

> **“The student understands their own body well enough to make sense of basic anatomy and health information, ask better questions, recognize important health concepts, and know when professional medical help is needed.”**

---

# 21. Final Product Statement

**AnatoLab is a conversational, interactive 3D human-body learning platform that turns anatomy from something students memorize into something they can see, question, manipulate, simulate, explain, and apply to everyday health knowledge.**

Its long-term learning journey is:

**Discover the body → Understand how it works → Explore what can go wrong → Learn how healthy habits support it → Practice → Test → Teach back → Build lifelong body literacy.**
